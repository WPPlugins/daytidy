<?php

namespace DayTidy\Application\Owner;

use DateTimeImmutable;
use DateTimeZone;
use DayTidy\Application\Configuration\Input;
use DayTidy\Application\ConfigurationTime;
use DayTidy\Application\ServiceError;
use DayTidy\Application\TimeRange;
use DayTidy\TimeZone;

/** Owner calendar semantics are independent of the guest API's 31-day contract. */
final class Period
{
    public DateTimeImmutable $from;
    public DateTimeImmutable $until;
    public DateTimeZone $timezone;

    /**
     * @param array<mixed> $input
     */
    public function __construct(array $input, ?DateTimeImmutable $now = null)
    {
        Input::object($input, ['date', 'start_date', 'end_date', 'from', 'until', 'timezone'], 'period');
        $name = $input['timezone'] ?? TimeZone::global()->getName();
        if (!is_string($name) || ConfigurationTime::timezone($name)['effective'] === null) Input::invalid('period.timezone');
        $this->timezone = new DateTimeZone($name);
        $now = ($now ?? new DateTimeImmutable('now'))->setTimezone($this->timezone);
        $utc = new DateTimeZone('UTC');
        if (isset($input['from']) || isset($input['until']))
        {
            if (isset($input['date']) || isset($input['start_date']) || isset($input['end_date'])) Input::invalid('period');
            $this->from = TimeRange::instant($input['from'] ?? '');
            $this->until = TimeRange::instant($input['until'] ?? '');
        }
        else
        {
            if (isset($input['date']) && (isset($input['start_date']) || isset($input['end_date']))) Input::invalid('period');
            $date = $input['date'] ?? null;
            if (is_string($date) && strtolower(trim($date)) === 'next week')
            {
                $start = $now->modify('monday next week')->format('Y-m-d');
                $end = (new DateTimeImmutable($start, $this->timezone))->modify('+6 days')->format('Y-m-d');
            }
            else
            {
                $start = $this->calendar($date ?? $input['start_date'] ?? 'today', $now);
                $end = $this->calendar($date ?? $input['end_date'] ?? $input['start_date'] ?? 'today', $now);
            }

            $next = (new DateTimeImmutable($end . ' 12:00:00', $this->timezone))->modify('+1 day')->format('Y-m-d');
            $this->from = $this->boundary($start)->setTimezone($utc);
            $this->until = $this->boundary($next)->setTimezone($utc);
        }

        $days = (int) $this->from->setTimezone($this->timezone)->diff($this->until->setTimezone($this->timezone))->format('%a');
        if ($this->until <= $this->from || $days > 366 || $this->until > $this->from->setTimezone($this->timezone)->modify('+366 days'))
            Input::invalid('period', 'date_range_too_large');
    }

    /**
     * @return array<mixed>
     */
    public function projection(): array
    {
        return ['from' => $this->from->format('Y-m-d\TH:i:s\Z'), 'until' => $this->until->format('Y-m-d\TH:i:s\Z'),
            'timezone' => $this->timezone->getName(), 'local_from' => $this->from->setTimezone($this->timezone)->format('c'),
            'local_until' => $this->until->setTimezone($this->timezone)->format('c')];
    }

    /**
     * @return array<mixed>
     */
    public function windows(): array
    {
        $windows = [];
        for ($start = $this->from; $start < $this->until; $start = $end)
        {
            $end = min($start->modify('+31 days'), $this->until);
            $windows[] = [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
        }

        return $windows;
    }

    /** Explicit wall clock selection must distinguish repeated hours. */
    public static function instant(string $value, DateTimeZone $zone): DateTimeImmutable
    {
        if (preg_match('/(?:Z|[+-]\d{2}:\d{2})$/D', $value)) return TimeRange::instant($value);
        $local = ConfigurationTime::local(str_replace('T', ' ', $value), $zone->getName());
        if ($local['status'] !== 'valid') throw new ServiceError($local['status'] === 'ambiguous' ? 'ambiguous_local_time' : 'invalid_local_time');
        return TimeRange::instant($local['utc']);
    }

    private function boundary(string $day): DateTimeImmutable
    {
        $value = ConfigurationTime::local($day . ' 00:00:00', $this->timezone->getName());
        if ($value['status'] !== 'valid') throw new ServiceError('invalid_local_time');
        return TimeRange::instant($value['utc']);
    }

    /**
     * @param mixed $value
     */
    private function calendar($value, DateTimeImmutable $now): string
    {
        if (!is_string($value) || strlen($value) > 40) Input::invalid('period.date');
        $value = strtolower(trim($value));
        if ($value === 'today' || $value === 'tomorrow') return $now->modify($value === 'today' ? '+0 days' : '+1 day')->format('Y-m-d');
        if (preg_match('/^(?:next )?(monday|tuesday|wednesday|thursday|friday|saturday|sunday)$/D', $value, $match))
            return $now->modify('next ' . $match[1])->format('Y-m-d');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $match))
            [$year, $month, $day] = [(int) $match[1], (int) $match[2], (int) $match[3]];
        else if (preg_match('/^(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:tember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?) (\d{1,2})(?:,? (\d{4}))?$/D', $value, $match))
        {
            $months = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];
            [$year, $month, $day] = [(int) ($match[3] ?? $now->format('Y')), array_search(substr($match[1], 0, 3), $months, true) + 1, (int) $match[2]];
        }
        else throw new ServiceError(ServiceError::INVALID_ARGUMENT, 'period.date');
        if ($year < 1 || !checkdate($month, $day, $year)) Input::invalid('period.date');
        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
