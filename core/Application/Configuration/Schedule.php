<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationTime;
use DayTidy\Application\ServiceError;
use DayTidy\Data\RepeatTypes;
use DayTidy\Data\Weekdays;
use DayTidy\Db;
use DayTidy\Db\SessionScheduler;
use DayTidy\Recurrence\IntradaySchedule;
use DayTidy\Modules\Offering\Core\Handlers\ScheduleMetabox;
use DayTidy\Modules\Offering\Core\Metaboxes\Schedule as EditorSchedule;
use DayTidy\Modules\Offering\Recurrence\Module as RecurrenceModule;
use DayTidy\Recurrence\Factory;
use DayTidy\TimeZone;
use Carbon\Carbon;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Exception;

final class Schedule
{
    private const CALENDAR = [RepeatTypes::DAILY, RepeatTypes::MONTHLY, RepeatTypes::YEARLY];
    private const OCCURRENCE_LIMIT = 1000;
    public const INTRADAY_LIMIT = 12000;
    public const INTRADAY_DAYS = 366;

    public static function intraday(string $frequency): bool
    {
        return in_array($frequency, [RepeatTypes::MINUTELY, RepeatTypes::HOURLY], true);
    }
    /**
     * @param mixed $input
     * @return array<mixed>
     */
    public static function normalize($input): array
    {
        $base = ['freq', 'timezone', 'schedule_duration'];
        $input = Input::object($input, array_merge($base, [
            'sessions', 'schedule_start', 'interval', 'days', 'finish_method', 'count', 'schedule_until',
            'monthdays', 'months', 'setpos', 'minutes', 'hours', 'rolling',
        ]), 'offering.schedule');
        $mode = Input::choice($input['freq'] ?? null, array_merge([RepeatTypes::WEEKLY, RepeatTypes::CUSTOM, RepeatTypes::MINUTELY, RepeatTypes::HOURLY], self::CALENDAR),
            'offering.schedule.freq', 'unsupported_mode');
        $zone = array_key_exists('timezone', $input) ? $input['timezone'] : 'global';
        if (!is_string($zone) || ($zone !== 'global' && ConfigurationTime::timezone($zone)['configured'] === null))
            Input::invalid('offering.schedule.timezone');
        $effective = $zone === 'global' ? TimeZone::global()->getName() : $zone;

        if ($mode === RepeatTypes::CUSTOM)
        {
            Input::object($input, array_merge($base, ['sessions']), 'offering.schedule');
            return self::custom($input, $zone, $effective);
        }

        if (self::intraday($mode) || in_array($mode, self::CALENDAR, true)) return self::calendar($input, $mode, $zone, $effective);

        Input::object($input, array_merge($base, [
            'schedule_start', 'interval', 'days', 'finish_method', 'count', 'schedule_until',
        ]), 'offering.schedule');
        return self::weekly($input, $zone, $effective);
    }

    /**
     * @param array<mixed> $input
     * @return array<mixed>
     */
    private static function custom(array $input, string $zone, string $effective): array
    {
        $path = 'offering.schedule.sessions';
        $ranges = [];
        foreach (Input::list($input['sessions'] ?? null, $path) as $index => $row)
        {
            $row = Input::object($row, ['start', 'end'], "$path.$index");
            $start = Input::local($row['start'] ?? null, $effective, "$path.$index.start");
            $end = Input::local($row['end'] ?? null, $effective, "$path.$index.end");
            if ($end['utc'] <= $start['utc'] || isset($ranges[$start['utc']]))
                Input::invalid("$path.$index", 'configuration_conflict');
            $ranges[$start['utc']] = [$start['local'], $end['local'], $end['utc']];
        }

        if (!$ranges) Input::invalid($path);
        ksort($ranges);
        $previous = null;
        foreach ($ranges as $start => $range)
        {
            if ($previous !== null && $start < $previous) Input::invalid($path, 'configuration_conflict');
            $previous = $range[2];
        }

        $first = reset($ranges)[0];
        return [
            'freq' => RepeatTypes::CUSTOM, 'timezone' => $zone, 'schedule_start' => $first,
            'schedule_duration' => self::duration($input['schedule_duration'] ?? ['hours' => 2]),
            'interval' => 1, 'finish_method' => 'count', 'count' => 1, 'schedule_until' => $first,
            'sessions' => array_map(static fn(array $range): string => $range[0] . ' - ' . $range[1], array_values($ranges)),
        ];
    }

    /**
     * @param array<mixed> $input
     * @return array<mixed>
     */
    private static function weekly(array $input, string $zone, string $effective): array
    {
        $path = 'offering.schedule';
        $start = Input::local($input['schedule_start'] ?? null, $effective, "$path.schedule_start");
        $duration = self::duration($input['schedule_duration'] ?? null);
        $interval = Input::integer($input['interval'] ?? 1, "$path.interval", 1, 366);
        $finish = Input::choice($input['finish_method'] ?? null, ['count', 'until'], "$path.finish_method");
        $count = 1;
        $until = $start['local'];
        if ($finish === 'count')
        {
            if (array_key_exists('schedule_until', $input)) Input::invalid("$path.schedule_until");
            $count = Input::integer($input['count'] ?? null, "$path.count", 1);
        }
        else
        {
            if (array_key_exists('count', $input)) Input::invalid("$path.count");
            $end = Input::local($input['schedule_until'] ?? null, $effective, "$path.schedule_until");
            if ($end['utc'] < $start['utc']) Input::invalid("$path.schedule_until");
            $until = $end['local'];
        }

        $days = [];
        foreach (Input::list($input['days'] ?? null, "$path.days", 7) as $day)
            $days[] = Input::choice($day, array_keys(Weekdays::get()), "$path.days");
        if (!$days || count($days) !== count(array_unique($days))) Input::invalid("$path.days");
        sort($days);
        $data = [
            'freq' => RepeatTypes::WEEKLY, 'timezone' => $zone, 'schedule_start' => $start['local'],
            'schedule_duration' => $duration, 'interval' => $interval, 'days' => $days,
            'finish_method' => $finish, 'count' => $count, 'schedule_until' => $until,
        ];
        // Expand the same weekly rule in a neutral timezone to validate intended local times
        // before PHP or the recurrence engine can normalize a DST gap.
        $wall = Factory::recurrence($data, new DateTimeZone('UTC'));
        $horizon = (new DateTimeImmutable($start['local'], new DateTimeZone('UTC')))->modify('+7 years');
        $length = new DateInterval(sprintf('P%dDT%dH%dM', $duration['days'], $duration['hours'], $duration['minutes']));
        $previous = null;
        $hasOccurrence = false;
        foreach ($wall as $occurrence)
        {
            $hasOccurrence = true;
            if ($occurrence > $horizon) break;
            $from = Input::local($occurrence->format('Y-m-d H:i:s'), $effective, "$path.schedule_start");
            $to = Input::local((clone $occurrence)->add($length)->format('Y-m-d H:i:s'), $effective, "$path.schedule_duration");
            if ($previous !== null && $from['utc'] < $previous) Input::invalid("$path.schedule_duration", 'configuration_conflict');
            $previous = $to['utc'];
        }

        if (!$hasOccurrence) Input::invalid("$path.days", 'configuration_conflict');
        return $data;
    }

    /**
     * @param array<mixed> $input
     * @return array<mixed>
     */
    private static function calendar(array $input, string $mode, string $zone, string $effective): array
    {
        $path = 'offering.schedule';
        $keys = ['freq', 'timezone', 'schedule_start', 'schedule_duration', 'interval',
            'days', 'monthdays', 'months', 'finish_method', 'count', 'schedule_until'];
        $intraday = self::intraday($mode);
        if ($intraday)
        {
            $keys[] = 'hours';
            $keys[] = 'rolling';
            if ($mode === RepeatTypes::MINUTELY) $keys[] = 'minutes';
        }
        else if ($mode !== RepeatTypes::DAILY) $keys[] = 'setpos';
        Input::object($input, $keys, $path);
        if (ConfigurationTime::timezone($effective)['kind'] !== 'iana')
            Input::invalid("$path.timezone", 'unsupported_mode');

        $start = Input::local($input['schedule_start'] ?? null, $effective, "$path.schedule_start");
        $year = (int) substr($start['local'], 0, 4);
        if ($year < 1000 || $year > 9992) Input::invalid("$path.schedule_start");
        $rolling = $intraday && array_key_exists('rolling', $input) && Input::boolean($input['rolling'], "$path.rolling");
        $finish = $rolling ? 'until' : Input::choice($input['finish_method'] ?? null, ['count', 'until'], "$path.finish_method");
        $data = [
            'freq' => $mode, 'timezone' => $zone, 'schedule_start' => $start['local'],
            'schedule_duration' => self::duration($input['schedule_duration'] ?? null),
            'interval' => Input::integer($input['interval'] ?? 1, "$path.interval", 1, 366),
            'finish_method' => $finish, 'count' => 1, 'schedule_until' => $start['local'],
        ];
        if ($rolling)
        {
            $data['rolling'] = true;
            $data['schedule_until'] = (new DateTimeImmutable($start['local'], new DateTimeZone('UTC')))
                ->modify('+90 days')->format('Y-m-d H:i:s');
        }
        else if ($finish === 'count')
        {
            if (array_key_exists('schedule_until', $input)) Input::invalid("$path.schedule_until");
            $data['count'] = Input::integer($input['count'] ?? null, "$path.count", 1);
            if ($data['count'] > ($intraday ? self::INTRADAY_LIMIT : self::OCCURRENCE_LIMIT))
                Input::invalid("$path.count", $intraday ? 'schedule_limit_exceeded' : ServiceError::INVALID_ARGUMENT);
        }
        else
        {
            if (array_key_exists('count', $input)) Input::invalid("$path.count");
            $end = Input::local($input['schedule_until'] ?? null, $effective, "$path.schedule_until");
            if ($end['utc'] < $start['utc']) Input::invalid("$path.schedule_until");
            $data['schedule_until'] = $end['local'];
        }

        $filters = ['days' => array_keys(Weekdays::get()), 'monthdays' => range(1, 31),
            'months' => range(1, 12), 'setpos' => array_keys(RepeatTypes::setPositions()),
            'hours' => range(0, 23), 'minutes' => range(0, 59)];
        foreach ($filters as $field => $allowed)
        {
            if (!array_key_exists($field, $input)) continue;
            $items = Input::list($input[$field], "$path.$field", count($allowed));
            foreach ($items as $value)
                if (!in_array($value, $allowed, true)) Input::invalid("$path.$field");
            if (count($items) !== count(array_unique($items))) Input::invalid("$path.$field");
            sort($items);
            $data[$field] = $items;
        }

        if (!empty($data['setpos']) && empty($data['days']) && empty($data['monthdays']) && empty($data['months']))
            Input::invalid("$path.setpos");

        if ($rolling) IntradaySchedule::rollingWindow($data, $effective);
        else self::occurrences($data, $effective);
        return $data;
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public static function editorIntraday(array $values): array
    {
        try
        {
            return self::normalize(self::editorIntradayInput($values));
        }
        catch (ServiceError $error) { throw $error; }
        catch (Exception $error) { throw new ServiceError(ServiceError::INVALID_ARGUMENT, 'offering.schedule'); }
    }

    /**
     * Compare the saved legacy rule before applying limits for a newly indexed schedule.
     * @param array<mixed> $values
     */
    public static function preservesLegacyEditorSchedule(int $id, array $values): bool
    {
        $frequency = $values['freq'] ?? '';
        if (!is_string($frequency) || !self::intraday($frequency)
            || get_post_meta($id, 'daytidy_freq', true) !== $frequency
            || metadata_exists('post', $id, IntradaySchedule::META)) return false;

        $filters = array_fill_keys(['days', 'hours', 'monthdays', 'months', 'minutes'], []);
        $fields = array_merge(['timezone', 'schedule_start', 'schedule_duration', 'interval',
            'finish_method', 'count', 'schedule_until'], array_keys($filters));
        $stored = ['freq' => $frequency];
        foreach ($fields as $field)
        {
            $value = get_post_meta($id, 'daytidy_' . $field, true);
            if ($value !== '') $stored[$field] = $value;
        }
        if (empty($stored['schedule_start']) || empty($values['schedule_start'])) return false;
        if (($stored['finish_method'] ?? 'count') === 'until'
            && (empty($stored['schedule_until']) || empty($values['schedule_until']))) return false;

        try
        {
            $submitted = self::editorIntradayInput($values + $filters);
            $saved = self::editorIntradayInput($stored + $filters);
            foreach ($filters as $field => $_)
            {
                if (!isset($submitted[$field])) continue;
                sort($submitted[$field]);
                sort($saved[$field]);
            }
            return $submitted === $saved;
        }
        catch (Exception $error) { return false; }
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    private static function editorIntradayInput(array $values): array
    {
        $handler = new ScheduleMetabox();
        [$duration] = $handler->duration($values);
        $start = Carbon::parse($values['schedule_start'] ?? EditorSchedule::start(), 'UTC')->format('Y-m-d H:i:s');
        $finish = $values['finish_method'] ?? 'count';
        $schedule = [
            'freq' => $values['freq'], 'timezone' => $values['timezone'] ?? 'global',
            'schedule_start' => $start, 'schedule_duration' => $duration,
            'interval' => $handler->interval($values), 'finish_method' => $finish,
        ];
        if (in_array($values['rolling'] ?? false, [true, 1, '1'], true)) $schedule['rolling'] = true;
        else if ($finish === 'count') $schedule['count'] = max(1, (int) ($values['count'] ?? 1));
        else if ($finish === 'until')
            $schedule['schedule_until'] = Carbon::parse($values['schedule_until'] ?? EditorSchedule::until(), 'UTC')
                ->format('Y-m-d H:i:s');

        $filters = ['days', 'hours', 'monthdays', 'months'];
        if ($values['freq'] === RepeatTypes::MINUTELY) $filters[] = 'minutes';
        foreach ($filters as $filter)
        {
            if (!array_key_exists($filter, $values)) continue;
            $items = Input::list($values[$filter], "offering.schedule.$filter");
            $schedule[$filter] = array_map(static function ($value) use ($filter)
            {
                return $filter !== 'days' && is_string($value) && ctype_digit($value) ? (int) $value : $value;
            }, $items);
        }

        return $schedule;
    }

    /**
     * Check editor wall times with the same native occurrence validator.
     * Editor counts and end dates can exceed the bounded ability contract.
     *
     * @param array<mixed> $values
     */
    public static function validateEditorCalendar(array $values): void
    {
        if (self::intraday((string) ($values['freq'] ?? '')))
        {
            self::editorIntraday($values);
            return;
        }

        if (!in_array($values['freq'] ?? null, self::CALENDAR, true)) return;
        try
        {
            $zone = (new TimeZone($values['timezone'] ?? 'global'))->get()->getName();
            $start = Carbon::parse($values['schedule_start'] ?? EditorSchedule::start(), 'UTC')->format('Y-m-d H:i:s');
            Input::local($start, $zone, 'offering.schedule.schedule_start');
            $until = Carbon::parse($values['schedule_until'] ?? EditorSchedule::until(), 'UTC')->format('Y-m-d H:i:s');
            $finish = ($values['finish_method'] ?? 'count') === 'until' ? 'until' : 'count';
            if ($finish === 'until') Input::local($until, $zone, 'offering.schedule.schedule_until');
            $horizon = (new DateTimeImmutable($start, new DateTimeZone('UTC')))->modify('+7 years')->format('Y-m-d H:i:s');
            $handler = new ScheduleMetabox();
            [$duration] = $handler->duration($values);
            $schedule = [
                'freq' => $values['freq'], 'schedule_start' => $start, 'schedule_duration' => $duration,
                'schedule_until' => min($until, $horizon), 'finish_method' => $finish,
                'count' => max(1, (int) ($values['count'] ?? 1)), 'interval' => $handler->interval($values),
                'days' => $handler->days($values), 'monthdays' => $handler->monthdays($values),
                'months' => $handler->months($values), 'setpos' => $handler->setPositions($values),
            ];
            self::occurrences($schedule, $zone, true);
        }
        catch (ServiceError $error) { throw $error; }
        catch (Exception $error) { Input::invalid('offering.schedule'); }
    }

    /**
     * @param array<mixed> $schedule
     * @return list<array{string, string}>
     */
    private static function occurrences(array $schedule, string $zone, bool $editor = false): array
    {
        $utc = new DateTimeZone('UTC');
        $timezone = new DateTimeZone($zone);
        $intraday = self::intraday($schedule['freq']);
        static $last = null;
        $key = $intraday ? hash('sha256', serialize([$schedule, $zone])) : null;
        if ($key !== null && $last !== null && $last[0] === $key) return $last[1];
        $limit = (new DateTimeImmutable($schedule['schedule_start'], $utc))
            ->modify($intraday ? '+' . self::INTRADAY_DAYS . ' days' : '+7 years')->format('Y-m-d H:i:s');
        $maximum = $intraday ? self::INTRADAY_LIMIT : self::OCCURRENCE_LIMIT;
        $count = $schedule['finish_method'] === 'count' ? $schedule['count'] : null;
        if ($count === null && $schedule['schedule_until'] > $limit)
            Input::invalid('offering.schedule.schedule_until', $intraday ? 'schedule_limit_exceeded' : ServiceError::INVALID_ARGUMENT);
        // Bound the native iterator even when an impossible COUNT rule would never yield.
        $bounded = array_replace($schedule, ['finish_method' => 'until',
            'schedule_until' => $count === null ? $schedule['schedule_until'] : $limit]);
        $duration = $schedule['schedule_duration'];
        $length = new DateInterval(sprintf('P%dDT%dH%dM', $duration['days'], $duration['hours'], $duration['minutes']));
        $previous = null;
        $result = [];
        try
        {
            $wall = Factory::recurrence($bounded, $utc);
            foreach ($wall as $occurrence)
            {
                $start = Input::local($occurrence->format('Y-m-d H:i:s'), $zone, 'offering.schedule.schedule_start');
                Input::local((clone $occurrence)->add($length)->format('Y-m-d H:i:s'), $zone, 'offering.schedule.schedule_duration');
                $endLocal = (new DateTime($start['local'], $timezone))->add($length)->format('Y-m-d H:i:s');
                $end = Input::local($endLocal, $zone, 'offering.schedule.schedule_duration');
                if ($end['utc'] <= $start['utc'] || ($previous !== null && $start['utc'] < $previous))
                    Input::invalid('offering.schedule.schedule_duration', 'configuration_conflict');
                $previous = $end['utc'];
                $result[] = [str_replace('T', ' ', substr($start['utc'], 0, 19)),
                    str_replace('T', ' ', substr($end['utc'], 0, 19))];
                if ($editor && count($result) === self::OCCURRENCE_LIMIT) break;
                if (count($result) > $maximum)
                    Input::invalid('offering.schedule', $intraday ? 'schedule_limit_exceeded' : ServiceError::INVALID_ARGUMENT);
                if (count($result) === $count) break;
            }
        }
        catch (InvalidArgumentException $error) { Input::invalid('offering.schedule'); }

        if (!$result) Input::invalid('offering.schedule', 'configuration_conflict');
        if (!$editor && $count !== null && count($result) !== $count)
            Input::invalid('offering.schedule.count', $intraday ? 'schedule_limit_exceeded' : 'configuration_conflict');
        if ($key !== null) $last = [$key, $result];
        return $result;
    }

    /**
     * @param mixed $value
     * @return array<mixed>
     */
    private static function duration($value): array
    {
        return Input::duration($value, 'offering.schedule.schedule_duration', 1);
    }

    /**
     * @param array<mixed> $view
     * @return array<mixed>
     */
    public static function display(array $view, string $zone): array
    {
        $duration = [];
        foreach ($view['duration'] as $part => $value) $duration[$part] = $value['configured'];
        $result = [
            'freq' => $view['frequency']['configured'], 'timezone' => $zone, 'schedule_duration' => $duration,
            'schedule_start' => $view['starts_at']['local'], 'schedule_until' => $view['until']['local'] ?? null,
            'interval' => $view['interval']['configured'], 'days' => $view['days']['configured'],
            'finish_method' => $view['finish_method']['configured'], 'count' => $view['count']['configured'],
            'sessions' => array_map(static fn(array $session): array => [
                'start' => $session['starts_at']['local'], 'end' => $session['ends_at']['local'],
            ], $view['sessions']),
        ];
        if (in_array($result['freq'], self::CALENDAR, true))
            foreach (['monthdays', 'months', 'setpos'] as $field) $result[$field] = $view[$field]['configured'];
        if (self::intraday((string) $result['freq']))
        {
            foreach (['minutes', 'hours', 'monthdays', 'months'] as $field) $result[$field] = $view[$field]['configured'];
            if (!empty($view['rolling'])) $result['rolling'] = true;
        }

        return $result;
    }

    /**
     * @param array<mixed> $schedule
     * @return array<mixed>
     */
    public static function fromCanonical(array $schedule): array
    {
        $schedule['sessions'] = array_map(static function (string $range): array
        {
            [$start, $end] = explode(' - ', $range, 2);
            return ['start' => $start, 'end' => $end];
        }, $schedule['sessions'] ?? []);
        return $schedule;
    }

    /**
     * UTC ranges for comparing a prepared schedule with existing allocations.
     * @param array<mixed> $schedule
     * @return list<array{string, string}>
     */
    public static function utcRanges(array $schedule, string $zone): array
    {
        if (!empty($schedule['rolling'])) return IntradaySchedule::rollingWindow($schedule, $zone)['ranges'];
        if ($schedule['freq'] !== RepeatTypes::CUSTOM) return self::occurrences($schedule, $zone);

        $ranges = [];
        foreach ($schedule['sessions'] as $range)
        {
            [$start, $end] = explode(' - ', $range, 2);
            $times = [Input::local($start, $zone, 'schedule.start'), Input::local($end, $zone, 'schedule.end')];
            $ranges[] = array_map(static fn(array $time): string => str_replace('T', ' ', substr($time['utc'], 0, 19)), $times);
        }

        return $ranges;
    }

    /** @param array<mixed> $schedule */
    public static function save(CheckedOffering $offering, array $schedule): void
    {
        if (!(new ScheduleMetabox())->save($offering, $schedule))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        (new RecurrenceModule())->storeRule($offering, $schedule, true);
        $intraday = self::intraday($schedule['freq']);
        $calendar = $intraday || in_array($schedule['freq'], self::CALENDAR, true);
        $maximum = SessionScheduler::getMaximum($schedule['freq']);
        (new SessionScheduler())->rescheduleChecked($offering, $maximum, $calendar);
    }

    /** @param array<mixed> $schedule */
    public static function verify(CheckedOffering $offering, array $schedule): void
    {
        $intraday = self::intraday($schedule['freq']);
        if (!$intraday && !in_array($schedule['freq'], self::CALENDAR, true)) return;
        $maximum = SessionScheduler::getMaximum($schedule['freq']);
        $index = $intraday ? IntradaySchedule::read($offering) : null;
        if ($intraday && !$index) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $expected = $index ? $index->first($maximum) : self::occurrences($schedule, $offering->getTimeZone()->getName());
        $db = new Db();
        $rows = $db->getResults($db->prepare(
            'SELECT starts_at_utc, ends_at_utc FROM #__daytidy_sessions WHERE offering_id=%d ORDER BY starts_at_utc LIMIT %d',
            $offering->id(), $maximum + 1
        ), ARRAY_N);
        if ($db->wpdb()->last_error || $rows !== array_slice($expected, 0, $maximum))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $rule = Factory::recurrence($schedule, $offering->getTimeZone())->rfcString();
        if ($offering->meta_get('daytidy_recurrence_rule', '') !== $rule)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $filters = ['minutes', 'hours', 'days', 'monthdays', 'months', 'setpos'];
        foreach ($filters as $field)
            if ($offering->meta_get('daytidy_' . $field, []) !== ($schedule[$field] ?? []))
                throw new ServiceError('configuration_conflict');
    }
}
