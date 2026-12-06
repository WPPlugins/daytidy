<?php
namespace DayTidy\Modules\Offering\Core\Handlers;

use DayTidy\Application\Configuration\Schedule as ConfigurationSchedule;
use DayTidy\Data\RepeatTypes;
use DayTidy\DateTime;
use Carbon\Carbon;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use DayTidy\Forms\Clients\Metabox as MetaboxForm;
use DayTidy\Interfaces\Form as FormInterface;
use Webilia\WP\Interfaces\Entity;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Helpers\Str;
use DayTidy\Recurrence\IntradaySchedule;
use DayTidy\Recurrence\Template;
use DayTidy\Modules\Offering\Core\Metaboxes\Schedule;

class ScheduleMetabox extends MetaboxForm implements FormInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function save(Entity $entity, array $values = []): bool
    {
        $intraday = ConfigurationSchedule::intraday((string) ($values['freq'] ?? ''));
        if ($intraday) $values = ConfigurationSchedule::editorIntraday($values) + $values;
        else ConfigurationSchedule::validateEditorCalendar($values);

        // Offering Timezone
        $timezone = $values['timezone'] ?? 'global';

        // Store Timezone at first
        $entity->meta_save('daytidy_timezone', $timezone);

        // Repeat Type
        $freq = Arr::ternary($values, 'freq', RepeatTypes::CUSTOM);

        // Sessions
        $sessions = $this->sessions($values, $entity->id());

        // Start
        [$start, $start_utc] = $this->start($values, $entity->id());

        // Duration
        [$duration, $duration_iso] = $this->duration($values);

        // Minutes
        $minutes = $this->minutes($values);

        // Hours
        $hours = $this->hours($values);

        // Month Days
        $monthdays = $this->monthdays($values);

        // Days
        $days = $this->days($values);

        // Months
        $months = $this->months($values);

        // Set positions
        $set_positions = $this->setPositions($values);

        // Interval
        $interval = $this->interval($values);

        // Finish
        [$method, $count, $until, $until_utc] = $this->finish($values, $entity->id());

        // Template the rules based on repeat type
        $template = Template::apply([
            'freq' => $freq,
            'sessions' => $sessions,
            'start' => $start,
            'start_utc' => $start_utc,
            'duration' => $duration,
            'duration_iso' => $duration_iso,
            'interval' => $interval,
            'minutes' => $minutes,
            'hours' => $hours,
            'monthdays' => $monthdays,
            'days' => $days,
            'months' => $months,
            'setpos' => $set_positions,
            'finish_method' => $method,
            'count' => $count,
            'until' => $until,
            'until_utc' => $until_utc,
        ]);

        // Extract the variables
        extract($template);

        // Meta Handler
        $entity->meta_store([
            'daytidy_timezone' => $timezone,
            'daytidy_freq' => $freq,
            'daytidy_sessions' => $sessions,
            'daytidy_schedule_start' => $start,
            'daytidy_schedule_duration' => $duration,
            'daytidy_schedule_duration_iso' => $duration_iso,
            'daytidy_interval' => $interval,
            'daytidy_minutes' => $minutes,
            'daytidy_hours' => $hours,
            'daytidy_monthdays' => $monthdays,
            'daytidy_days' => $days,
            'daytidy_months' => $months,
            'daytidy_setpos' => $set_positions,
            'daytidy_finish_method' => $method,
            'daytidy_count' => $count,
            'daytidy_schedule_until' => $until,
        ]);

        if (!$intraday && $entity->meta_get(IntradaySchedule::META, null) !== null)
        {
            $entity->meta_delete(IntradaySchedule::META);
            $entity->meta_delete(IntradaySchedule::REFILL);
        }

        return true;
    }

    /**
     * @param mixed[] $values
     * @param int $offering_id
     * @return mixed[]
     */
    private function sessions(array $values, int $offering_id): array
    {
        // Sessions
        $raw_sessions = Arr::ternary($values, 'sessions', []);

        $sessions = [];
        foreach ($raw_sessions as $datetime)
        {
            [$start, $end] = explode(' - ', Str::trim($datetime));

            $sessions[] = [
                'start' => Carbon::parse($start)->format(DateTimeFormat::tech()),
                'end' => Carbon::parse($end)->format(DateTimeFormat::tech()),
                'start_utc' => (new DateTime($start, $offering_id))->to_UTC(DateTimeFormat::tech()),
                'end_utc' => (new DateTime($end, $offering_id))->to_UTC(DateTimeFormat::tech()),
            ];
        }

        // Sort Sessions
        usort($sessions, function($a, $b)
        {
            return strtotime($a['start']) - strtotime($b['start']);
        });

        return $sessions;
    }

    /**
     * @param mixed[] $values
     * @param int $offering_id
     * @return string[]
     */
    public function start(array $values, int $offering_id): array
    {
        $start = Arr::ternary($values, 'schedule_start', Schedule::start());

        return [
            Carbon::parse($start)->format(DateTimeFormat::wp()),
            (new DateTime($start, $offering_id))->to_UTC(DateTimeFormat::wp())
        ];
    }

    /**
     * @param mixed[] $values
     * @return mixed[]
     */
    public function duration(array $values): array
    {
        /**
         * Duration
         */
        $duration = Arr::ternary($values, 'schedule_duration', []);

        $days = (int) Arr::ternary($duration, 'days', 0);
        $hours = (int) Arr::ternary($duration, 'hours', 2);
        $minutes = (int) Arr::ternary($duration, 'minutes', 0);

        // Validation
        $days = max($days, 0);
        $hours = max($hours, 0);
        $minutes = max($minutes, 0);

        if ($days === 0 and $hours === 0 and $minutes === 0) $hours = 2;

        /**
         * Duration ISO
         */
        $ISO = 'P';
        if ($days > 0) $ISO .= $days.'D';

        if ($hours > 0 || $minutes > 0)
        {
            $ISO .= 'T';
            if ($hours > 0) $ISO .= $hours.'H';
            if ($minutes > 0) $ISO .= $minutes.'M';
        }

        return [[
            'days' => $days,
            'hours' => $hours,
            'minutes' => $minutes,
        ], $ISO];
    }

    /**
     * @param mixed[] $values
     * @return int
     */
    public function interval(array $values): int
    {
        $interval = (int) Arr::ternary($values, 'interval', 1);

        // Validation
        $interval = max($interval, 1);

        return $interval;
    }

    /**
     * @param mixed[] $values
     * @return mixed[]
     */
    public function minutes(array $values): array
    {
        return Arr::isset_and_array($values, 'minutes') ? $values['minutes'] : [];
    }

    /**
     * @param mixed[] $values
     * @return mixed[]
     */
    public function hours(array $values): array
    {
        return Arr::isset_and_array($values, 'hours') ? $values['hours'] : [];
    }

    /**
     * @param mixed[] $values
     * @return mixed[]
     */
    public function monthdays(array $values): array
    {
        return Arr::isset_and_array($values, 'monthdays') ? $values['monthdays'] : [];
    }

    /**
     * @param mixed[] $values
     * @return mixed[]
     */
    public function days(array $values): array
    {
        return Arr::isset_and_array($values, 'days') ? $values['days'] : [];
    }

    /**
     * @param mixed[] $values
     * @return mixed[]
     */
    public function months(array $values): array
    {
        return Arr::isset_and_array($values, 'months') ? $values['months'] : [];
    }

    /**
     * @param mixed[] $values
     * @return mixed[]
     */
    public function setPositions(array $values): array
    {
        return Arr::isset_and_array($values, 'setpos') ? $values['setpos'] : [];
    }

    /**
     * @param mixed[] $values
     * @param int $offering_id
     * @return mixed[]
     */
    public function finish(array $values, int $offering_id): array
    {
        /**
         * Finish Method
         */
        $method = Arr::ternary($values, 'finish_method', 'count');
        if (!in_array($method, ['count', 'until'])) $method = 'count';

        /**
         * Count
         */
        $count = (int) Arr::ternary($values, 'count', 1);
        $count = max($count, 1);

        /**
         * Until
         */
        $until = Arr::ternary($values, 'schedule_until', Schedule::until());

        $local = Carbon::parse($until)->format(DateTimeFormat::wp());
        $UTC = (new DateTime($until, $offering_id))->to_UTC(DateTimeFormat::wp());

        return [$method, $count, $local, $UTC];
    }
}
