<?php

namespace DayTidy\Recurrence;

use DateTimeImmutable;
use DateTimeZone;
use DateInterval;
use DayTidy\Application\Configuration\Schedule;
use DayTidy\Application\ConfigurationTime;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\CapacityLocks;
use DayTidy\Db;
use DayTidy\Interfaces\Advent;

final class IntradaySchedule
{
    public const META = 'daytidy_intraday_schedule';
    public const REFILL = 'daytidy_intraday_refill_at';
    private const HORIZON_DAYS = 90;
    private const REFILL_DAYS = 30;

    /** @var array<string, string> */
    private array $months;

    /** @param array<mixed> $index */
    private function __construct(array $index)
    {
        $this->months = $index['months'];
    }

    /** @param array<mixed> $schedule */
    public static function store(Advent $offering, array $schedule): void
    {
        $zone = $offering->getTimeZone()->getName();
        $rule = Factory::recurrence($schedule, new DateTimeZone($zone))->rfcString();
        $index = compact('zone', 'rule', 'schedule');
        if (!empty($schedule['rolling']))
        {
            $window = self::rollingWindow($schedule, $zone);
            $index += ['coverage_until' => $window['until'], 'skipped_wall_times' => $window['skipped']];
            $ranges = $window['ranges'];
            $offering->meta_save(self::REFILL, self::refillAt($window['until'], $zone));
        }
        else
        {
            $ranges = Schedule::utcRanges($schedule, $zone);
            $offering->meta_delete(self::REFILL);
        }

        $index['months'] = self::pack($ranges);
        $offering->meta_save(self::META, $index);
    }

    /**
     * Generate a bounded window on the original cadence in local wall time.
     * @param array<mixed> $schedule
     * @return array{ranges:list<array{string,string}>,until:string,skipped:int}
     */
    public static function rollingWindow(array $schedule, string $zone, ?string $from = null): array
    {
        $utc = new DateTimeZone('UTC');
        $timezone = new DateTimeZone($zone);
        $format = 'Y-m-d H:i:s';
        $today = (new DateTimeImmutable('today', $timezone))->format($format);
        $from = max($from ?? $today, $schedule['schedule_start'], $today);
        $start = new DateTimeImmutable($schedule['schedule_start'], $utc);
        $window = new DateTimeImmutable($from, $utc);
        $until = (new DateTimeImmutable(max($today, $schedule['schedule_start']), $utc))
            ->modify('+' . self::HORIZON_DAYS . ' days')->format($format);
        $step = $schedule['interval'] * ($schedule['freq'] === 'hourly' ? 3600 : 60);
        $cycles = intdiv($window->getTimestamp() - $start->getTimestamp(), $step);
        $anchor = $start->setTimestamp($start->getTimestamp() + $cycles * $step)->format($format);
        $rule = Factory::recurrence(array_replace($schedule, ['schedule_start' => $anchor, 'finish_method' => 'until',
            'schedule_until' => $until]), $utc);
        $parts = $schedule['schedule_duration'];
        $duration = new DateInterval(sprintf('P%dDT%dH%dM', $parts['days'], $parts['hours'], $parts['minutes']));
        $ranges = [];
        $skipped = 0;
        $previous = '';
        foreach ($rule as $occurrence)
        {
            $local = $occurrence->format($format);
            if ($local < $from || $local >= $until) continue;
            if (count($ranges) + $skipped >= Schedule::INTRADAY_LIMIT) throw new ServiceError('schedule_limit_exceeded');
            $startTime = ConfigurationTime::local($local, $zone);
            $wallEnd = ConfigurationTime::local((clone $occurrence)->add($duration)->format($format), $zone);
            if ($startTime['status'] !== 'valid' || $wallEnd['status'] !== 'valid')
            {
                ++$skipped;
                continue;
            }

            $end = (new DateTimeImmutable($local, $timezone))->add($duration);
            $fromUtc = (new DateTimeImmutable($startTime['utc']))->setTimezone($utc)->format($format);
            $untilUtc = $end->setTimezone($utc)->format($format);
            if ($fromUtc < $previous || $untilUtc <= $fromUtc) throw new ServiceError('configuration_conflict', 'schedule.duration');
            $previous = $untilUtc;
            $ranges[] = [$fromUtc, $untilUtc];
        }

        if (!$ranges && $from === max($today, $schedule['schedule_start']))
            throw new ServiceError('configuration_conflict', 'schedule');
        return compact('ranges', 'until', 'skipped');
    }

    private static function refillAt(string $until, string $zone): string
    {
        return (new DateTimeImmutable($until, new DateTimeZone($zone)))->modify('-' . self::REFILL_DAYS . ' days')
            ->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * @param list<array{string,string}> $ranges
     * @return array<string,string>
     */
    private static function pack(array $ranges): array
    {
        $months = [];
        foreach ($ranges as [$start, $end]) $months[substr($start, 0, 7)][] = "$start/$end";
        return array_map(static fn(array $month): string => implode("\n", $month), $months);
    }

    public static function refill(Advent $offering): void
    {
        $locks = new CapacityLocks();
        if (!$locks->acquireOffering($offering->id(), 0)) return;
        try
        {
            wp_cache_delete($offering->id(), 'post_meta');
            $index = $offering->meta_get(self::META, null);
            if (empty($index['schedule']['rolling']) || !self::read($offering)) return;
            $zone = $index['zone'];
            $from = $index['coverage_until'];
            if (self::refillAt($from, $zone) > gmdate('Y-m-d H:i:s')) return;
            $window = self::rollingWindow($index['schedule'], $zone, $from);
            $lastMonth = end($index['months']);
            if ($lastMonth && $window['ranges'])
            {
                $last = explode("\n", $lastMonth);
                [, $previousEnd] = explode('/', end($last), 2);
                if ($window['ranges'][0][0] < $previousEnd) throw new ServiceError('configuration_conflict', 'schedule.duration');
            }

            $oldest = gmdate('Y-m', time() - self::HORIZON_DAYS * DAY_IN_SECONDS);
            foreach ($index['months'] as $month => $entries)
                if ($month < $oldest) unset($index['months'][$month]);
            foreach (self::pack($window['ranges']) as $month => $entries)
                $index['months'][$month] = isset($index['months'][$month]) ? $index['months'][$month] . "\n" . $entries : $entries;
            $index['coverage_until'] = $window['until'];
            $index['skipped_wall_times'] += $window['skipped'];
            $offering->meta_save(self::META, $index);
            $offering->meta_save(self::REFILL, self::refillAt($window['until'], $zone));
        }
        finally { $locks->release(); }
    }

    /** @return array<mixed>|null */
    public static function coverage(Advent $offering): ?array
    {
        $index = $offering->meta_get(self::META, null);
        if (empty($index['schedule']['rolling'])) return null;
        return ['until_local' => $index['coverage_until'], 'refill_at_utc' => self::refillAt($index['coverage_until'], $index['zone']),
            'target_days' => self::HORIZON_DAYS, 'maximum_occurrences_per_pass' => Schedule::INTRADAY_LIMIT,
            'skipped_wall_times' => $index['skipped_wall_times']];
    }

    public static function read(Advent $offering): ?self
    {
        $index = $offering->meta_get(self::META, null);
        if ($index === null) return null;
        if (!is_array($index) || !is_array($index['months'] ?? null)
            || (!$index['months'] && empty($index['schedule']['rolling']))
            || $index['rule'] !== $offering->meta_get('daytidy_recurrence_rule', '')
            || $index['zone'] !== $offering->getTimeZone()->getName())
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return new self($index);
    }

    /** @return array<mixed>|null */
    public static function inherited(Advent $offering): ?array
    {
        $index = $offering->meta_get(self::META, null);
        return is_array($index) && ($index['schedule']['timezone'] ?? '') === 'global' ? $index['schedule'] : null;
    }

    /** @return list<array{string, string}> */
    public function first(int $limit): array
    {
        return $this->select(null, null, $limit);
    }

    public function hasUpcoming(): bool
    {
        return (bool) $this->upcoming(gmdate('Y-m-d H:i:s'), null, 1);
    }

    /** @return list<array{string, string}> */
    public function upcoming(string $from, ?string $until, int $limit): array
    {
        return $this->select($from, $until, $limit);
    }

    /**
     * Materialize only the requested UTC starts. A limited scan returns the first
     * uncovered start, so a search cursor cannot skip an unwritten occurrence.
     */
    public static function materialize(
        Advent $offering,
        ?DateTimeImmutable $from,
        ?DateTimeImmutable $until,
        int $limit,
        string $mode = 'window',
        ?float $deadline = null
    ): ?DateTimeImmutable
    {
        if ($offering->meta_get(self::META, null) === null) return $until;
        $db = new Db();
        $locks = new CapacityLocks($db);
        if (!$locks->acquireOffering($offering->id(), 0)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        try
        {
            // The schedule editor and another request may have changed or rebuilt the index.
            wp_cache_delete($offering->id(), 'post_meta');
            $index = self::read($offering);
            if (!$index) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $utc = new DateTimeZone('UTC');
            $ranges = $index->select(
                $from ? $from->setTimezone($utc)->format('Y-m-d H:i:s') : null,
                $until ? $until->setTimezone($utc)->format('Y-m-d H:i:s') : null,
                $limit + 1,
                $mode
            );
            $next = count($ranges) > $limit ? array_pop($ranges) : null;
            foreach (array_chunk($ranges, 500) as $batch)
            {
                if ($deadline !== null && microtime(true) >= $deadline) return new DateTimeImmutable($batch[0][0], $utc);
                self::insert($offering, $db, $batch);
            }

            return $next ? new DateTimeImmutable($next[0], $utc) : $until;
        }
        finally { $locks->release(); }
    }

    /** @return list<array{string, string}> */
    private function select(?string $from, ?string $until, int $limit, string $mode = 'window'): array
    {
        $ranges = [];
        $reverse = $mode === 'past' || $mode === 'last';
        $months = $reverse ? array_reverse($this->months, true) : $this->months;
        foreach ($months as $month => $entries)
        {
            if ($mode === 'window' && $from !== null && $month < substr($from, 0, 7)) continue;
            if ($until !== null && $month > substr($until, 0, 7)) break;
            $rangesInMonth = explode("\n", $entries);
            if ($reverse) $rangesInMonth = array_reverse($rangesInMonth);
            foreach ($rangesInMonth as $entry)
            {
                [$start, $end] = explode('/', $entry, 2);
                if ($until !== null && $start >= $until) break;
                if ($mode === 'past' && $end >= $from) continue;
                if ($mode === 'ongoing' && ($start > $from || $end <= $from)) continue;
                if ($mode === 'ongoing_or_upcoming' && $end <= $from) continue;
                if (($mode === 'window' || $mode === 'upcoming') && $from !== null && $start < $from) continue;
                $ranges[] = [$start, $end];
                if (count($ranges) === $limit) return $ranges;
            }
        }

        return $ranges;
    }

    /** @param list<array{string, string}> $ranges */
    public static function insert(Advent $offering, Db $db, array $ranges): void
    {
        if (!$ranges) return;
        $utc = new DateTimeZone('UTC');
        $zone = $offering->getTimeZone();
        $visible = (int) $offering->meta_get('daytidy_public', 1);
        $rows = [];
        foreach ($ranges as [$start, $end])
        {
            $localStart = (new DateTimeImmutable($start, $utc))->setTimezone($zone)->format('Y-m-d H:i:s');
            $rows[$localStart] = [$offering->id(), $localStart,
                (new DateTimeImmutable($end, $utc))->setTimezone($zone)->format('Y-m-d H:i:s'), $start, $end, $visible];
        }

        // Avoid advancing AUTO_INCREMENT for existing rows on normal read-back.
        // A reconnect would lose the advisory lock held by the caller.
        $wpdb = $db->wpdb();
        $retries = $wpdb->__get('reconnect_retries');
        $wpdb->__set('reconnect_retries', 0);
        try
        {
            $keys = implode(',', array_fill(0, count($rows), '%s'));
            $existing = $db->getCol($db->prepare(
                "SELECT starts_at FROM #__daytidy_sessions WHERE offering_id=%d AND starts_at IN ($keys)",
                array_merge([$offering->id()], array_keys($rows))
            ));
            if ($wpdb->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $missing = array_diff_key($rows, array_fill_keys($existing, true));
            if (!$missing) return;

            $tuples = implode(',', array_fill(0, count($missing), '(%d,%s,%s,%s,%s,%d)'));
            if ($db->query($db->prepare(
                "INSERT INTO #__daytidy_sessions (offering_id, starts_at, ends_at, starts_at_utc, ends_at_utc, visible)
                 VALUES $tuples", array_merge(...array_values($missing))
            )) === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }
        finally { $wpdb->__set('reconnect_retries', $retries); }
    }
}
