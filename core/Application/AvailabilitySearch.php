<?php

namespace DayTidy\Application;

use DateTimeImmutable;
use DateTimeZone;
use Generator;

final class AvailabilitySearch
{
    private ?DateTimeImmutable $from;
    private DateTimeImmutable $first_day;
    private DateTimeZone $timezone;
    private int $days;
    private string $start;
    private string $end;
    private string $match;
    /** @var int[] */
    private array $weekdays;
    private bool $fixedOffset;

    /** @param int[] $weekdays ISO weekday numbers, Monday = 1. */
    public function __construct(DateTimeZone $timezone, string $from, int $days, string $start, string $end, string $match, array $weekdays, bool $allowFixedOffset = false)
    {
        if ($days < 1 || $days > 90
            || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $start)
            || !preg_match('/^(?:(?:[01][0-9]|2[0-3]):[0-5][0-9]|24:00)$/D', $end)
            || $end <= $start || !in_array($match, ['fully_within', 'starts_within'], true)
            || count(array_unique($weekdays)) !== count($weekdays))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        foreach ($weekdays as $weekday)
            if ($weekday < 1 || $weekday > 7) throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $this->fixedOffset = !in_array($timezone->getName(), DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true);
        if ($this->fixedOffset && (!$allowFixedOffset || !preg_match('/^[+-](?:0[0-9]|1[0-4]):[0-5][0-9]$/D', $timezone->getName())))
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);

        $utc = new DateTimeZone('UTC');
        $date_only = (bool) preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $from, $parts);
        if ($date_only)
        {
            if (!checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $instant = new DateTimeImmutable($from, $timezone);
            if ($instant->format('Y-m-d') !== $from) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        }
        else $instant = TimeRange::instant($from)->setTimezone($timezone);

        $first_day = DateTimeImmutable::createFromFormat('!Y-m-d', $instant->format('Y-m-d'), $utc);
        if (!$first_day || (int) $first_day->format('Y') < 1 || (int) $first_day->modify("+$days days")->format('Y') > 9999)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        sort($weekdays, SORT_NUMERIC);
        $this->from = $date_only ? null : $instant->setTimezone($utc);
        $this->first_day = $first_day;
        $this->timezone = $timezone;
        $this->days = $days;
        $this->start = $start;
        $this->end = $end;
        $this->match = $match;
        $this->weekdays = $weekdays;
    }

    /** @return array<mixed> */
    public function filters(): array
    {
        return [$this->from ? BookingSelection::timestamp($this->from) : $this->first_day->format('Y-m-d'),
            $this->timezone->getName(), $this->days,
            $this->start, $this->end, $this->match, $this->weekdays];
    }

    public function fits(DateTimeImmutable $end, DateTimeImmutable $window_end): bool
    {
        return $this->match === 'starts_within' || $end <= $window_end;
    }

    /** @return Generator<int, array{DateTimeImmutable, DateTimeImmutable}> */
    public function windows(): Generator
    {
        $utc = new DateTimeZone('UTC');
        $day = $this->first_day;
        $last = $day->modify("+{$this->days} days");
        $from = $this->from ? $this->from->getTimestamp() : $day->getTimestamp() - 86400;

        // Intersect the local window with each constant-offset segment. A skipped
        // hour contributes nothing. The two occurrences of a repeated hour are
        // both searchable, in chronological order.
        $transition_start = $day->getTimestamp() - 86400;
        $transition_end = $last->getTimestamp() + 86400;
        $transitions = $this->timezone->getTransitions($transition_start, $transition_end);
        if ($transitions === false && $this->fixedOffset)
            $transitions = [['ts' => $transition_start, 'offset' => $this->timezone->getOffset($this->first_day)]];
        if ($transitions === false) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        $windows = [];
        for (; $day < $last; $day = $day->modify('+1 day'))
        {
            if ($this->weekdays && !in_array((int) $day->format('N'), $this->weekdays, true)) continue;
            $wall_start = (new DateTimeImmutable($day->format('Y-m-d') . ' ' . $this->start, $utc))->getTimestamp();
            $wall_end = (new DateTimeImmutable($day->format('Y-m-d') . ' ' . $this->end, $utc))->getTimestamp();
            $day_windows = [];
            foreach ($transitions as $index => $transition)
            {
                $start = max($from, $transition['ts'], $wall_start - $transition['offset']);
                $end = min($transitions[$index + 1]['ts'] ?? $transition_end, $wall_end - $transition['offset']);
                if ($start >= $end) continue;
                $previous = count($day_windows) - 1;
                if ($previous >= 0 && $day_windows[$previous][1] === $start) $day_windows[$previous][1] = $end;
                else $day_windows[] = [$start, $end];
            }

            foreach ($day_windows as $window) $windows[] = $window;
        }

        sort($windows);
        foreach ($windows as [$start, $end])
            yield [(new DateTimeImmutable('@' . $start))->setTimezone($utc), (new DateTimeImmutable('@' . $end))->setTimezone($utc)];
    }
}
