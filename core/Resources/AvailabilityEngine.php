<?php
namespace DayTidy\Resources;

use DayTidy\Booking\Records;
use DayTidy\Data\ResourceExceptionTypes;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\Weekdays;
use DayTidy\Db;
use DayTidy\Entities\Offering;
use DayTidy\Interfaces\Advent as AdventInterface;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Sessions\Session;
use DateInterval;
use DateTime;
use DateTimeZone;
use Exception;
use Webilia\WP\Formats\DateTime as DateTimeFormat;

class AvailabilityEngine
{
    private Repository $repository;
    private Db $db;
    private bool $snapshot_enabled = false;

    /** @var array<string, Resource[]> */
    private array $resource_pools = [];
    /** @var array<int, AvailabilityWindow[]> */
    private array $availability = [];
    /** @var array<int, ExceptionPeriod[]> */
    private array $exceptions = [];
    /** @var array<string, int> */
    private array $capacities = [];
    /** @var array<string, mixed[]> */
    private array $option_records = [];
    /** @var array<string, string> */
    private array $session_ends = [];
    /** @var array<int, array{0: string, 1: string}> */
    private array $resource_record_ranges = [];
    /** @var array<int, object[]> */
    private array $resource_records = [];
    /** @var array<int, array{0: string, 1: string}> */
    private array $offering_record_ranges = [];
    /** @var array<int, array<string, object[]>> */
    private array $offering_records = [];

    public function __construct(?Repository $repository = null, ?Db $db = null)
    {
        $this->repository = $repository ?: new Repository();
        $this->db = $db ?: new Db();
    }

    // Share only within one read-only scan. Booking validation uses fresh engines.
    public static function snapshot(): self
    {
        $engine = new self();
        $engine->snapshot_enabled = true;

        return $engine;
    }

    /** @param Session[] $sessions */
    public function primeSessions(Offering $offering, array $sessions): void
    {
        if (!$this->snapshot_enabled || !count($sessions)) return;

        $UTC = new DateTimeZone('UTC');
        $options = $offering->getOptions()->all();
        $resource_ids = [];
        $needs_option_records = false;
        foreach ($options as $option)
        {
            if (!$option->requiresResource() || $option->capacityBehavior() !== OptionCapacityBehaviors::RESOURCE_CAPACITY)
            {
                $needs_option_records = true;
            }
            if (!$option->requiresResource()) continue;
            foreach ($this->eligibleResources($offering, $option) as $resource) $resource_ids[$resource->id()] = $resource->id();
        }

        $earliest = $latest = $latest_end = null;
        foreach ($sessions as $session)
        {
            $datetime = $session->startDateTime(DateTimeFormat::tech(), $UTC);
            $session_end = $session->endDateTime(DateTimeFormat::tech(), $UTC);
            $this->session_ends[$offering->id() . ':' . $datetime] = $session_end;
            $earliest = $earliest === null ? $datetime : min($earliest, $datetime);
            $latest = $latest === null ? $datetime : max($latest, $datetime);
            $latest_end = $latest_end === null ? $session_end : max($latest_end, $session_end);
        }
        if ($earliest === null || $latest === null || $latest_end === null) return;

        $start = $end = null;
        foreach ($options as $option)
        {
            $option_start = new DateTime($earliest, $UTC);
            $option_start->sub(new DateInterval('PT' . $option->bufferBeforeMinutes() . 'M'));
            $duration = $option->durationMinutes();
            $option_end = $duration > 0
                ? (new DateTime($latest, $UTC))->add(new DateInterval('PT' . $duration . 'M'))
                : new DateTime($latest_end, $UTC);
            $option_end->add(new DateInterval('PT' . $option->bufferAfterMinutes() . 'M'));
            $start = $start === null || $option_start < $start ? $option_start : $start;
            $end = $end === null || $option_end > $end ? $option_end : $end;
        }
        if (!$start || !$end) return;

        $from = $start->format(DateTimeFormat::tech());
        $until = $end->format(DateTimeFormat::tech());
        $this->primeResourceRecords(array_values($resource_ids), $from, $until);

        if (!$needs_option_records) return;
        $offering_id = $offering->id();
        $range = $this->offering_record_ranges[$offering_id] ?? null;
        if ($range && $range[0] <= $from && $range[1] >= $until) return;
        if ($range)
        {
            $from = min($from, $range[0]);
            $until = max($until, $range[1]);
        }

        $records = $this->db->getResults($this->db->prepare(
            "SELECT * FROM `#__daytidy_booking_lines`
            WHERE `offering_id` = %d
            AND `status` IN ('publish', 'pending', 'draft', 'future', 'private')
            AND `reserves_capacity` = 1
            AND `session_starts_at` >= %s AND `session_starts_at` <= %s",
            $offering_id, $from, $until
        ));
        $this->offering_records[$offering_id] = [];
        foreach ($records as $record)
        {
            $key = $record->option_id . ':' . $record->session_starts_at;
            $this->offering_records[$offering_id][$key][] = $record;
        }
        $this->offering_record_ranges[$offering_id] = [$from, $until];
    }

    /** @param int[] $resource_ids */
    private function primeResourceRecords(array $resource_ids, string $from, string $until): void
    {
        $load_ids = [];
        foreach ($resource_ids as $resource_id)
        {
            $range = $this->resource_record_ranges[$resource_id] ?? null;
            if ($range && $range[0] <= $from && $range[1] >= $until) continue;
            $load_ids[] = $resource_id;
        }
        if (!count($load_ids)) return;

        foreach ($load_ids as $resource_id)
        {
            $range = $this->resource_record_ranges[$resource_id] ?? null;
            if (!$range) continue;
            $from = min($from, $range[0]);
            $until = max($until, $range[1]);
        }

        $placeholders = implode(',', array_fill(0, count($load_ids), '%d'));
        $records = $this->db->getResults($this->db->prepare(
            "SELECT `resource_id`, `booking_post_id`, `resource_units`, `session_starts_at`, `session_ends_at`
            FROM `#__daytidy_booking_lines`
            WHERE `resource_id` IN ($placeholders)
            AND `status` IN ('publish', 'pending', 'draft', 'future', 'private')
            AND `reserves_capacity` = 1
            AND `session_starts_at` < %s AND `session_ends_at` > %s
            ORDER BY `session_starts_at` ASC",
            array_merge($load_ids, [$until, $from])
        ));
        foreach ($load_ids as $resource_id)
        {
            $this->resource_records[$resource_id] = [];
            $this->resource_record_ranges[$resource_id] = [$from, $until];
        }
        foreach ($records as $record) $this->resource_records[(int) $record->resource_id][] = $record;
    }

    /** @return mixed[] */
    public function optionRecords(AdventInterface $offering, OfferingOption $option, string $session): array
    {
        $start = new DateTime($session, new DateTimeZone('UTC'));
        if ($option->bufferBeforeMinutes() > 0) $start->sub(new DateInterval('PT' . $option->bufferBeforeMinutes() . 'M'));
        $datetime = $start->format(DateTimeFormat::tech());
        $range = $this->offering_record_ranges[$offering->id()] ?? null;
        if ($this->snapshot_enabled && $range && $range[0] <= $datetime && $range[1] >= $datetime)
        {
            $records = $this->offering_records[$offering->id()][$option->id() . ':' . $datetime] ?? [];
            $excluded = $option->availabilityExcludedBookingId();

            return $excluded > 0 ? array_values(array_filter($records, static function(object $record) use ($excluded): bool
            {
                return (int) $record->booking_post_id !== $excluded;
            })) : $records;
        }

        $key = implode(':', [
            $offering->id(), $option->id(), $session,
            $option->bufferBeforeMinutes(), $option->availabilityExcludedBookingId(),
        ]);
        if ($this->snapshot_enabled && isset($this->option_records[$key])) return $this->option_records[$key];

        $records = (new Records())->all(
            $offering->id(), $option->id(), $session, $option, $option->availabilityExcludedBookingId()
        );
        if ($this->snapshot_enabled) $this->option_records[$key] = $records;

        return $records;
    }

    /**
     * @param string[] $sessions
     */
    public function optionAvailable(
        AdventInterface $offering,
        OfferingOption $option,
        array $sessions,
        int $quantity = 0,
        int $exclude_booking_id = 0
    ): bool
    {
        if (!$option->requiresResource() || !count($sessions)) return true;

        $required = $option->usesResourceCapacity() ? max(1, $quantity) : 1;

        foreach ($sessions as $session)
        {
            if (!count($this->availableResourceIds($offering, $option, (string) $session, $required, $exclude_booking_id)))
            {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string[] $sessions
     */
    public function availableCapacity(
        AdventInterface $offering,
        OfferingOption $option,
        array $sessions,
        int $exclude_booking_id = 0
    ): int
    {
        if (!$option->requiresResource() || !count($sessions)) return 0;

        $capacity = null;
        foreach ($sessions as $session)
        {
            $session_capacity = 0;
            foreach ($this->eligibleResources($offering, $option) as $resource)
            {
                $session_capacity = max(
                    $session_capacity,
                    $this->resourceCapacity($offering, $resource, $option, (string) $session, $exclude_booking_id)
                );
            }

            $capacity = $capacity === null ? $session_capacity : min($capacity, $session_capacity);
        }

        return max(0, (int) ($capacity ?? 0));
    }

    // A single booking uses one resource, so no session can exceed this bound.
    public function capacityUpperBound(AdventInterface $offering, OfferingOption $option): int
    {
        $maximum = 0;
        foreach ($this->eligibleResources($offering, $option) as $resource)
        {
            $maximum = max($maximum, $resource->capacity());

            foreach ($this->resourceAvailability($resource->id()) as $window)
            {
                $maximum = max($maximum, (int) $window->capacity());
            }

            foreach ($this->resourceExceptions($resource->id()) as $exception)
            {
                if ($exception->type() !== ResourceExceptionTypes::AVAILABLE) continue;
                $maximum = max($maximum, (int) $exception->capacity());
            }
        }

        return $maximum;
    }

    /**
     * @return int[]
     */
    public function availableResourceIds(
        AdventInterface $offering,
        OfferingOption $option,
        string $session,
        int $required_capacity = 1,
        int $exclude_booking_id = 0
    ): array
    {
        return array_map(function(Resource $resource): int
        {
            return $resource->id();
        }, $this->availableResources($offering, $option, $session, $required_capacity, $exclude_booking_id));
    }

    /**
     * @param string[] $sessions
     * @return int[]
     */
    public function availableResourceIdsForSessions(
        AdventInterface $offering,
        OfferingOption $option,
        array $sessions,
        int $required_capacity = 1,
        int $exclude_booking_id = 0
    ): array
    {
        $available = null;
        foreach ($sessions as $session)
        {
            $session_available = $this->availableResourceIds(
                $offering,
                $option,
                (string) $session,
                $required_capacity,
                $exclude_booking_id
            );

            $available = $available === null
                ? $session_available
                : array_values(array_intersect($available, $session_available));

            if (!count($available)) return [];
        }

        return array_values(array_unique($available ?? []));
    }

    public function sessionHasAvailableOption(Offering $offering, Session $session): bool
    {
        $UTC = new DateTimeZone('UTC');
        $session_start = $session->startDateTime(DateTimeFormat::tech(), $UTC);
        if ($this->snapshot_enabled)
        {
            $this->session_ends[$offering->id() . ':' . $session_start] = $session->endDateTime(DateTimeFormat::tech(), $UTC);
        }
        $options = $offering->getOptions()
            ->setSessions([$session_start])
            ->all();

        foreach ($options as $option)
        {
            $option->setAvailabilityEngine($this);
            if ($option->isAvailable()) return true;
        }

        return false;
    }

    /**
     * @return Resource[]
     */
    private function availableResources(
        AdventInterface $offering,
        OfferingOption $option,
        string $session,
        int $required_capacity = 1,
        int $exclude_booking_id = 0
    ): array
    {
        $available = [];
        foreach ($this->eligibleResources($offering, $option) as $resource)
        {
            $capacity = $this->resourceCapacity($offering, $resource, $option, $session, $exclude_booking_id);
            if ($capacity >= max(1, $required_capacity)) $available[] = $resource;
        }

        return $available;
    }

    /**
     * @return Resource[]
     */
    private function eligibleResources(AdventInterface $offering, OfferingOption $option): array
    {
        $resources = $this->resourcePool(ResourceScopes::GLOBAL);

        if (ResourceScopes::enabled(ResourceScopes::OFFERING))
        {
            $resources = array_merge($resources, $this->resourcePool(ResourceScopes::OFFERING, $offering->id()));
        }

        $eligible_ids = $option->eligibleResourceIds();
        if (!count($eligible_ids)) return $resources;

        return array_values(array_filter($resources, function(Resource $resource) use ($eligible_ids): bool
        {
            return in_array($resource->id(), $eligible_ids, true);
        }));
    }

    /** @return Resource[] */
    private function resourcePool(string $scope, int $offering_id = 0): array
    {
        $key = $scope . ':' . $offering_id;
        if ($this->snapshot_enabled && isset($this->resource_pools[$key])) return $this->resource_pools[$key];

        $args = ['scope' => $scope, 'active' => true, 'limit' => 0];
        if ($offering_id > 0) $args['offering_id'] = $offering_id;
        $resources = $this->repository->resources($args);
        if ($this->snapshot_enabled) $this->resource_pools[$key] = $resources;

        return $resources;
    }

    /** @return AvailabilityWindow[] */
    private function resourceAvailability(int $resource_id): array
    {
        if ($this->snapshot_enabled && isset($this->availability[$resource_id])) return $this->availability[$resource_id];

        $availability = $this->repository->availability($resource_id, true);
        if ($this->snapshot_enabled) $this->availability[$resource_id] = $availability;

        return $availability;
    }

    /** @return ExceptionPeriod[] */
    private function resourceExceptions(int $resource_id): array
    {
        if ($this->snapshot_enabled && isset($this->exceptions[$resource_id])) return $this->exceptions[$resource_id];

        $exceptions = $this->repository->exceptions($resource_id, null, null, true);
        if ($this->snapshot_enabled) $this->exceptions[$resource_id] = $exceptions;

        return $exceptions;
    }

    private function resourceCapacity(
        AdventInterface $offering,
        Resource $resource,
        OfferingOption $option,
        string $session,
        int $exclude_booking_id = 0
    ): int
    {
        if (!$resource->active()) return 0;

        [$start, $end] = $this->optionInterval($offering, $option, $session);
        if ($end <= $start) return 0;

        $timezone = $this->timezone($offering, $resource);
        $key = implode(':', [
            $resource->id(), $timezone->getName(), $start->getTimestamp(), $end->getTimestamp(), $exclude_booking_id,
        ]);
        if ($this->snapshot_enabled && isset($this->capacities[$key])) return $this->capacities[$key];

        $capacity = $this->intervalCapacity($resource, $start, $end, $timezone, $exclude_booking_id);
        if ($this->snapshot_enabled) $this->capacities[$key] = $capacity;

        return $capacity;
    }

    private function intervalCapacity(
        Resource $resource,
        DateTime $start,
        DateTime $end,
        DateTimeZone $timezone,
        int $exclude_booking_id
    ): int
    {
        $start_local = (clone $start)->setTimezone($timezone);
        $end_local = (clone $end)->setTimezone($timezone);

        $availability = $this->resourceAvailability($resource->id());
        $exceptions = $this->resourceExceptions($resource->id());

        $capacity = null;
        foreach ($this->segments($start_local, $end_local) as $segment)
        {
            [$segment_start, $segment_end] = $segment;
            $segment_capacity = $this->segmentCapacity(
                $resource,
                $segment_start,
                $segment_end,
                $availability,
                $exceptions,
                $timezone
            );

            $capacity = $capacity === null ? $segment_capacity : min($capacity, $segment_capacity);
            if ($capacity <= 0) return 0;
        }

        $booked = $this->bookedCapacity($resource->id(), $start, $end, $exclude_booking_id);

        return max(0, (int) ($capacity ?? 0) - $booked);
    }

    /**
     * @return DateTime[]
     */
    private function optionInterval(AdventInterface $offering, OfferingOption $option, string $session): array
    {
        $UTC = new DateTimeZone('UTC');
        $start = new DateTime($session, $UTC);
        $duration = $option->durationMinutes();
        $end = $duration > 0
            ? (clone $start)->add(new DateInterval('PT' . $duration . 'M'))
            : $this->sessionEnd($offering, $session, $start);

        if ($option->bufferBeforeMinutes() > 0)
        {
            $start->sub(new DateInterval('PT' . $option->bufferBeforeMinutes() . 'M'));
        }

        if ($option->bufferAfterMinutes() > 0)
        {
            $end->add(new DateInterval('PT' . $option->bufferAfterMinutes() . 'M'));
        }

        return [$start, $end];
    }

    private function sessionEnd(AdventInterface $offering, string $session, DateTime $start): DateTime
    {
        $UTC = new DateTimeZone('UTC');
        $key = $offering->id() . ':' . $session;
        if ($this->snapshot_enabled && isset($this->session_ends[$key]))
        {
            return new DateTime($this->session_ends[$key], $UTC);
        }

        $end = null;
        try
        {
            $session_object = Session::getByTimestamp($session, $offering);
            if ($session_object)
            {
                $end = new DateTime($session_object->endDateTime(DateTimeFormat::tech(), $UTC), $UTC);
            }
        }
        catch (Exception $e)
        {
        }

        $end = $end ?? (clone $start)->add($offering->getInterval());
        if ($this->snapshot_enabled) $this->session_ends[$key] = $end->format(DateTimeFormat::tech());

        return $end;
    }

    /**
     * @return array<int, array<int, DateTime>>
     */
    private function segments(DateTime $start, DateTime $end): array
    {
        $segments = [];
        $cursor = clone $start;

        while ($cursor < $end)
        {
            $next_day = (clone $cursor)->modify('tomorrow')->setTime(0, 0, 0);
            $segment_end = $next_day < $end ? $next_day : clone $end;

            if ($segment_end > $cursor)
            {
                $segments[] = [clone $cursor, clone $segment_end];
            }

            $cursor = $segment_end;
        }

        return $segments;
    }

    /**
     * @param AvailabilityWindow[] $availability
     * @param ExceptionPeriod[] $exceptions
     */
    private function segmentCapacity(
        Resource $resource,
        DateTime $start,
        DateTime $end,
        array $availability,
        array $exceptions,
        DateTimeZone $timezone
    ): int
    {
        $capacity = $this->weeklyCapacity($resource, $start, $end, $availability);
        $capacity = max($capacity, $this->availableExceptionCapacity($resource, $start, $end, $exceptions, $timezone));

        foreach ($exceptions as $exception)
        {
            if (!$exception->active() || $exception->type() !== ResourceExceptionTypes::UNAVAILABLE) continue;
            if (!$this->overlapsException($exception, $start, $end, $timezone)) continue;

            if ($exception->capacity() === null) return 0;
            $capacity = min($capacity, $exception->capacity());
        }

        return max(0, $capacity);
    }

    /**
     * @param AvailabilityWindow[] $availability
     */
    private function weeklyCapacity(Resource $resource, DateTime $start, DateTime $end, array $availability): int
    {
        $capacity = 0;
        $weekday = $this->weekday($start);

        foreach ($availability as $window)
        {
            if (!$window->active() || $window->weekday() !== $weekday) continue;

            [$window_start, $window_end] = $this->availabilityWindowInterval($start, $window);
            if ($window_start > $start || $window_end < $end) continue;

            $capacity = max($capacity, $window->capacity() ?: $resource->capacity());
        }

        return $capacity;
    }

    /**
     * @return DateTime[]
     */
    private function availabilityWindowInterval(DateTime $date, AvailabilityWindow $window): array
    {
        $start = $this->timeOnDate($date, $window->startsAt());
        $end = $this->timeOnDate($date, $window->endsAt());

        if ($end <= $start) $end->add(new DateInterval('P1D'));

        return [$start, $end];
    }

    private function timeOnDate(DateTime $date, string $time): DateTime
    {
        $parts = explode(':', $time);

        return (clone $date)->setTime(
            isset($parts[0]) ? (int) $parts[0] : 0,
            isset($parts[1]) ? (int) $parts[1] : 0,
            isset($parts[2]) ? (int) $parts[2] : 0
        );
    }

    /**
     * @param ExceptionPeriod[] $exceptions
     */
    private function availableExceptionCapacity(
        Resource $resource,
        DateTime $start,
        DateTime $end,
        array $exceptions,
        DateTimeZone $timezone
    ): int
    {
        $capacity = 0;
        foreach ($exceptions as $exception)
        {
            if (!$exception->active() || $exception->type() !== ResourceExceptionTypes::AVAILABLE) continue;
            if (!$this->exceptionCovers($exception, $start, $end, $timezone)) continue;

            $capacity = max($capacity, $exception->capacity() ?: $resource->capacity());
        }

        return $capacity;
    }

    private function overlapsException(
        ExceptionPeriod $exception,
        DateTime $start,
        DateTime $end,
        DateTimeZone $timezone
    ): bool
    {
        [$exception_start, $exception_end] = $this->exceptionInterval($exception, $timezone);

        return $exception_start < $end && $exception_end > $start;
    }

    private function exceptionCovers(
        ExceptionPeriod $exception,
        DateTime $start,
        DateTime $end,
        DateTimeZone $timezone
    ): bool
    {
        [$exception_start, $exception_end] = $this->exceptionInterval($exception, $timezone);

        return $exception_start <= $start && $exception_end >= $end;
    }

    /**
     * @return DateTime[]
     */
    private function exceptionInterval(ExceptionPeriod $exception, DateTimeZone $timezone): array
    {
        return [
            new DateTime($exception->startsAt(), $timezone),
            new DateTime($exception->endsAt(), $timezone),
        ];
    }

    private function bookedCapacity(int $resource_id, DateTime $start, DateTime $end, int $exclude_booking_id = 0): int
    {
        $from = $start->format(DateTimeFormat::tech());
        $until = $end->format(DateTimeFormat::tech());
        $range = $this->resource_record_ranges[$resource_id] ?? null;
        if ($this->snapshot_enabled && $range && $range[0] <= $from && $range[1] >= $until)
        {
            $booked = 0;
            foreach ($this->resource_records[$resource_id] as $record)
            {
                if ($record->session_starts_at >= $until) break;
                if ($record->session_ends_at <= $from) continue;
                if ($exclude_booking_id > 0 && (int) $record->booking_post_id === $exclude_booking_id) continue;
                $booked += (int) $record->resource_units;
            }

            return max(0, absint($booked));
        }

        $where = '';
        $args = [
            $resource_id,
            $end->format(DateTimeFormat::tech()),
            $start->format(DateTimeFormat::tech()),
        ];

        $exclude_booking_id = absint($exclude_booking_id);
        if ($exclude_booking_id > 0)
        {
            $where = 'AND `booking_post_id` <> %d';
            $args[] = $exclude_booking_id;
        }

        $query = $this->db->prepare(
            "SELECT COALESCE(SUM(`resource_units`), 0)
            FROM `#__daytidy_booking_lines`
            WHERE `resource_id` = %d
            AND `status` IN ('publish', 'pending', 'draft', 'future', 'private')
            AND `reserves_capacity` = 1
            AND `session_starts_at` < %s
            AND `session_ends_at` > %s
            $where",
            $args
        );

        return max(0, absint($this->db->getVar($query)));
    }

    private function timezone(AdventInterface $offering, Resource $resource): DateTimeZone
    {
        $timezone = $resource->timezone();

        try
        {
            return new DateTimeZone($timezone ?: $offering->getTimeZone()->getName());
        }
        catch (Exception $e)
        {
            return $offering->getTimeZone();
        }
    }

    private function weekday(DateTime $date): string
    {
        return [
            0 => Weekdays::SUNDAY,
            1 => Weekdays::MONDAY,
            2 => Weekdays::TUESDAY,
            3 => Weekdays::WEDNESDAY,
            4 => Weekdays::THURSDAY,
            5 => Weekdays::FRIDAY,
            6 => Weekdays::SATURDAY,
        ][(int) $date->format('w')];
    }
}
