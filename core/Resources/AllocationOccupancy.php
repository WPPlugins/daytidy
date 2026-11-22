<?php

namespace DayTidy\Resources;

/** Prefix totals over half-open UTC allocation intervals. */
final class AllocationOccupancy
{
    /** @var array<mixed> */
    private array $points = [];
    /** @var array<mixed> */
    private array $positions = [];
    /** @var array<mixed> */
    private array $starts = [];
    /** @var array<mixed> */
    private array $ends = [];

    /** @param list<array{int, int, int, \DateTimeZone, bool}> $allocations */
    public function __construct(array $allocations)
    {
        $starts = [];
        $ends = [];
        foreach ($allocations as [$from, $until, $units])
        {
            $starts[$from] = ($starts[$from] ?? 0) + $units;
            $ends[$until] = ($ends[$until] ?? 0) + $units;
        }

        $points = array_keys($starts + $ends);
        sort($points, SORT_NUMERIC);
        $this->points = $points;
        $this->positions = array_flip($points);
        $started = 0;
        $ended = 0;
        foreach ($points as $instant)
        {
            $this->starts[] = $started += $starts[$instant] ?? 0;
            $this->ends[] = $ended += $ends[$instant] ?? 0;
        }
    }

    public function overlappingUnits(int $start, int $end): int
    {
        return $this->starts[$this->positions[$end] - 1] - $this->ends[$this->positions[$start]];
    }

    /** @return array{int, int} Indices of the first and last bands touched by [start, end). */
    public function bands(int $start, int $end): array
    {
        return [
            $this->positions[$start] ?? (self::lowerBound($this->points, $start) - 1),
            ($this->positions[$end] ?? self::lowerBound($this->points, $end)) - 1,
        ];
    }

    public function point(int $index): int
    {
        return $this->points[$index];
    }

    public function units(int $band): int
    {
        return $this->starts[$band] - $this->ends[$band];
    }

    /** @param list<int> $values */
    public static function lowerBound(array $values, int $target): int
    {
        $left = 0;
        $right = count($values);
        while ($left < $right)
        {
            $mid = intdiv($left + $right, 2);
            if ($values[$mid] < $target) $left = $mid + 1;
            else $right = $mid;
        }

        return $left;
    }
}
