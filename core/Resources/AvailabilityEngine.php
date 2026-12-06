<?php
namespace DayTidy\Resources;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\Records;
use DayTidy\Booking\SupplementalAllocations;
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
    private const SEARCH_RESERVATION_GROUPS = 8192;

    private ?int $search_resource_id = null;
    private Repository $repository;
    private Db $db;
    private bool $snapshot_enabled = false;
    private bool $appointment_scan = false;
    private bool $configuration_only = false;

    public function forAppointments(): self
    {
        $this->appointment_scan = true;
        return $this;
    }

    /** @var array<string, Resource[]> */
    private array $resource_pools = [];
    /** @var array<int, Resource|null> */
    private array $resources = [];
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

    /** Test configured capacity before bookings and dated reductions consume it. */
    public static function configurationSnapshot(): self
    {
        $engine = self::snapshot();
        $engine->configuration_only = true;
        return $engine;
    }

    public function checksBookingWindow(): bool { return !$this->configuration_only; }

    public function restrictSearchResource(int $resource_id): void
    {
        $this->search_resource_id = $resource_id;
    }

    /** @param Session[] $sessions */
    public function primeSearchBatch(Offering $offering, OfferingOption $option, array $sessions): bool
    {
        // Keep staff configuration cached. Inventory only needs the current batch.
        $this->capacities = $this->option_records = $this->session_ends = [];
        $this->resource_record_ranges = $this->resource_records = [];
        $this->offering_record_ranges = $this->offering_records = [];
        return $this->prime($offering, $sessions, $option);
    }

    /** @param Session[] $sessions */
    public function primeSessions(Offering $offering, array $sessions): void
    {
        $this->prime($offering, $sessions, null);
    }

    /** @param Session[] $sessions */
    private function prime(Offering $offering, array $sessions, ?OfferingOption $search_option): bool
    {
        if (!$this->snapshot_enabled || !count($sessions)) return true;

        $UTC = new DateTimeZone('UTC');
        $options = $search_option ? [$search_option] : $offering->getOptions()->all();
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
            foreach ($option->requiredResourceIds() as $id) $resource_ids[$id] = $id;
        }

        $earliest = $latest = $latest_end = null;
        $option_dates = [];
        $buffer = $search_option ? new DateInterval('PT' . $search_option->bufferBeforeMinutes() . 'M') : null;
        foreach ($sessions as $session)
        {
            $datetime = $session->startDateTime(DateTimeFormat::tech(), $UTC);
            $session_end = $session->endDateTime(DateTimeFormat::tech(), $UTC);
            $this->session_ends[$offering->id() . ':' . $datetime] = $session_end;
            if ($buffer) $option_dates[] = (new DateTime($datetime, $UTC))->sub($buffer)->format(DateTimeFormat::tech());
            $earliest = $earliest === null ? $datetime : min($earliest, $datetime);
            $latest = $latest === null ? $datetime : max($latest, $datetime);
            $latest_end = $latest_end === null ? $session_end : max($latest_end, $session_end);
        }

        if ($this->configuration_only || $earliest === null || $latest === null || $latest_end === null) return true;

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

        if (!$start || !$end) return true;

        $from = $start->format(DateTimeFormat::tech());
        $until = $end->format(DateTimeFormat::tech());
        if (!$this->primeResourceRecords(array_values($resource_ids), $from, $until, $search_option !== null))
            return false;

        if (!$needs_option_records) return true;
        $offering_id = $offering->id();
        $range = $this->offering_record_ranges[$offering_id] ?? null;
        if ($range && $range[0] <= $from && $range[1] >= $until) return true;
        if ($range)
        {
            $from = min($from, $range[0]);
            $until = max($until, $range[1]);
        }

        $capacity = Records::ACTIVE_CAPACITY;
        if ($search_option)
        {
            $dates = implode(',', array_fill(0, count($option_dates), '%s'));
            $records = $this->db->getResults($this->db->prepare(
                "SELECT `option_id`, `session_starts_at`, SUM(ABS(`quantity`)) AS quantity,
                        SUM(ABS(`capacity_units`)) AS capacity_units
                FROM `#__daytidy_booking_lines`
                WHERE `offering_id` = %d AND `option_id` = %d AND $capacity
                AND `session_starts_at` IN ($dates)
                GROUP BY `option_id`, `session_starts_at`",
                array_merge([$offering_id, $search_option->id()], $option_dates)
            ));
            $this->requireSearchRead();
        }
        else
        {
            $records = $this->db->getResults($this->db->prepare(
                "SELECT * FROM `#__daytidy_booking_lines`
                WHERE `offering_id` = %d
                AND $capacity
                AND `session_starts_at` >= %s AND `session_starts_at` <= %s",
                $offering_id, $from, $until
            ));
        }

        $this->offering_records[$offering_id] = [];
        foreach ($records as $record)
        {
            $key = $record->option_id . ':' . $record->session_starts_at;
            $this->offering_records[$offering_id][$key][] = $record;
        }

        $this->offering_record_ranges[$offering_id] = [$from, $until];
        return true;
    }

    /** @param int[] $resource_ids */
    private function primeResourceRecords(array $resource_ids, string $from, string $until, bool $search): bool
    {
        $load_ids = [];
        foreach ($resource_ids as $resource_id)
        {
            $range = $this->resource_record_ranges[$resource_id] ?? null;
            if ($range && $range[0] <= $from && $range[1] >= $until) continue;
            $load_ids[] = $resource_id;
        }

        if (!count($load_ids)) return true;

        foreach ($load_ids as $resource_id)
        {
            $range = $this->resource_record_ranges[$resource_id] ?? null;
            if (!$range) continue;
            $from = min($from, $range[0]);
            $until = max($until, $range[1]);
        }

        $columns = $search ? '0 AS booking_post_id, SUM(resource_units) AS resource_units' : 'booking_post_id, resource_units';
        $group = $search ? 'GROUP BY resource_id, session_starts_at, session_ends_at' : '';
        $limit = $search ? 'LIMIT ' . (self::SEARCH_RESERVATION_GROUPS + 1) : '';
        $occupancy = (new SupplementalAllocations($this->db))->capacityQuery($load_ids, $from, $until);
        $records = $this->db->getResults("SELECT resource_id, $columns, session_starts_at, session_ends_at
            FROM ($occupancy) occupancy $group ORDER BY session_starts_at ASC $limit");
        $this->requireSearchRead();
        if ($search)
        {
            $this->requireSearchRead();
            if (count($records) > self::SEARCH_RESERVATION_GROUPS) return false;
        }

        foreach ($load_ids as $resource_id)
        {
            $this->resource_records[$resource_id] = [];
            $this->resource_record_ranges[$resource_id] = [$from, $until];
        }

        foreach ($records as $record) $this->resource_records[(int) $record->resource_id][] = $record;
        return true;
    }

    private function requireSearchRead(): void
    {
        if ($this->db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    /** @return mixed[] */
    public function optionRecords(AdventInterface $offering, OfferingOption $option, string $session): array
    {
        if ($this->configuration_only) return [];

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

    /** @return Resource[] */
    public function resourcesForOption(AdventInterface $offering, OfferingOption $option): array
    {
        return $this->eligibleResources($offering, $option);
    }

    /** @return list<Resource> */
    public function requiredResourcesForOption(AdventInterface $offering, OfferingOption $option): array
    {
        $resources = [];
        foreach ($option->requiredResourceIds() as $id)
        {
            $resource = $this->resource($id);
            if ($resource && $resource->active() && ($resource->scope() === ResourceScopes::GLOBAL
                || (ResourceScopes::enabled(ResourceScopes::OFFERING) && $resource->offeringId() === $offering->id())))
                $resources[] = $resource;
        }

        return $resources;
    }

    private function requiredResourcesAvailable(AdventInterface $offering, OfferingOption $option, string $session, int $exclude): bool
    {
        $resources = $this->requiredResourcesForOption($offering, $option);
        if (count($resources) !== count($option->requiredResourceIds())) return false;
        foreach ($resources as $resource)
            if ($this->resourceCapacity($offering, $resource, $option, $session, $exclude) < 1) return false;
        return true;
    }

    /**
     * Check the combined new occupancy, splitting at every appointment boundary.
     *
     * @param array<array-key, mixed[]> $items
     */
    public function appointmentAllocationsFit(Offering $offering, array $items, int $exclude_booking_id = 0): bool
    {
        $groups = [];
        foreach ($items as $item)
        {
            $id = absint($item['resource_id'] ?? 0);
            if (!$id) continue;
            $item_offering = $item['offering'] ?? $offering;
            $option = $item_offering->getOptions()->get(absint($item['option_id'] ?? 0));
            if (!$option) return false;
            [$start, $end] = $this->optionInterval($item_offering, $option, $item['start']);
            $groups[$id][] = [$start, $end, max(1, (int) ($item['resource_units'] ?? 1)), $item_offering];
            foreach ($option->requiredResourceIds() as $required)
                $groups[$required][] = [$start, $end, 1, $item_offering];
        }

        foreach ($groups as $id => $intervals)
        {
            $resource = $this->resource($id);
            if (!$resource || !$resource->active()) return false;
            $points = [];
            foreach ($intervals as [$start, $end])
            {
                $points[$start->getTimestamp()] = $start;
                $points[$end->getTimestamp()] = $end;
            }

            ksort($points);
            $points = array_values($points);
            for ($i = 0; $i < count($points) - 1; $i++)
            {
                $required = 0;
                foreach ($intervals as [$start, $end, $units, $item_offering])
                    if ($start < $points[$i + 1] && $end > $points[$i]) $required += $units;
                // Resource-owned timezone wins; otherwise preserve each offering's timezone.
                foreach ($intervals as [$start, $end, $units, $item_offering])
                    if ($required && $start < $points[$i + 1] && $end > $points[$i]
                        && $this->intervalCapacity($resource, $points[$i], $points[$i + 1], $this->timezone($item_offering, $resource), $exclude_booking_id) < $required) return false;
            }
        }

        return true;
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
        int $exclude_booking_id = 0,
        ?int $resource_id = null
    ): int
    {
        if (!$option->requiresResource() || !count($sessions)) return 0;

        $resources = $this->eligibleResources($offering, $option);
        if ($resource_id !== null)
            $resources = array_filter($resources, static fn(Resource $resource): bool => $resource->id() === $resource_id);

        $capacity = null;
        foreach ($sessions as $session)
        {
            if (!$this->requiredResourcesAvailable($offering, $option, (string) $session, $exclude_booking_id)) return 0;
            $session_capacity = 0;
            foreach ($resources as $resource)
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

    // A shared session uses one resource. Independent appointments can use multiple resources.
    public function capacityUpperBound(AdventInterface $offering, OfferingOption $option, bool $across_resources = false): int
    {
        $maximum = 0;
        foreach ($this->eligibleResources($offering, $option) as $resource)
        {
            $resource_maximum = max(0, $resource->capacity());

            foreach ($this->resourceAvailability($resource->id()) as $window)
            {
                $resource_maximum = max($resource_maximum, (int) $window->capacity());
            }

            foreach ($this->resourceExceptions($resource->id()) as $exception)
            {
                if ($exception->type() !== ResourceExceptionTypes::AVAILABLE) continue;
                $resource_maximum = max($resource_maximum, (int) $exception->capacity());
            }

            $maximum = $across_resources ? $maximum + $resource_maximum : max($maximum, $resource_maximum);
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
        if (!$this->requiredResourcesAvailable($offering, $option, $session, $exclude_booking_id)) return [];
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

        if ($offering->id() > 0 && ResourceScopes::enabled(ResourceScopes::OFFERING))
        {
            $resources = array_merge($resources, $this->resourcePool(ResourceScopes::OFFERING, $offering->id()));
        }

        $eligible_ids = $option->eligibleResourceIds();
        $required = $option->requiredResourceIds();
        $selected = $this->search_resource_id;
        if (!$eligible_ids && !$required && $selected === null) return $resources;

        return array_values(array_filter($resources, static function(Resource $resource) use ($eligible_ids, $required, $selected): bool
        {
            return !in_array($resource->id(), $required, true) && ($selected === null || $resource->id() === $selected)
                && (!$eligible_ids || in_array($resource->id(), $eligible_ids, true));
        }));
    }

    private function resource(int $id): ?Resource
    {
        if ($this->snapshot_enabled && array_key_exists($id, $this->resources)) return $this->resources[$id];

        $resource = $this->repository->resource($id);
        if ($this->snapshot_enabled) $this->resources[$id] = $resource;

        return $resource;
    }

    /** @return Resource[] */
    private function resourcePool(string $scope, int $offering_id = 0): array
    {
        $key = $scope . ':' . $offering_id;
        if ($this->snapshot_enabled && isset($this->resource_pools[$key])) return $this->resource_pools[$key];

        $args = ['scope' => $scope, 'active' => true, 'limit' => 0];
        if ($offering_id > 0) $args['offering_id'] = $offering_id;
        $resources = $this->repository->resources($args);
        if ($this->snapshot_enabled)
        {
            $this->resource_pools[$key] = $resources;
            foreach ($resources as $resource) $this->resources[$resource->id()] = $resource;
        }

        return $resources;
    }

    /** @return AvailabilityWindow[] */
    private function resourceAvailability(int $resource_id): array
    {
        if ($this->snapshot_enabled && isset($this->availability[$resource_id])) return $this->availability[$resource_id];

        $availability = $this->repository->availability($resource_id, true);
        if ($this->configuration_only) $this->requireSearchRead();
        if ($this->snapshot_enabled) $this->availability[$resource_id] = $availability;

        return $availability;
    }

    /** @return ExceptionPeriod[] */
    private function resourceExceptions(int $resource_id): array
    {
        if ($this->snapshot_enabled && isset($this->exceptions[$resource_id])) return $this->exceptions[$resource_id];

        $exceptions = $this->repository->exceptions($resource_id, null, null, true);
        if ($this->configuration_only)
        {
            $this->requireSearchRead();
            $exceptions = array_filter($exceptions, static fn(ExceptionPeriod $period): bool =>
                $period->type() === ResourceExceptionTypes::AVAILABLE);
        }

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

        return $this->intervalCapacity($resource, $start, $end, $this->timezone($offering, $resource), $exclude_booking_id);
    }

    private function intervalCapacity(
        Resource $resource,
        DateTime $start,
        DateTime $end,
        DateTimeZone $timezone,
        int $exclude_booking_id
    ): int
    {
        // Allocation matching and option filtering share the same interval reads.
        // Include scan mode because exact appointment checks split capacity boundaries.
        $key = implode(':', [
            $resource->id(), $timezone->getName(), $start->getTimestamp(), $end->getTimestamp(),
            $exclude_booking_id, (int) $this->appointment_scan,
        ]);
        if ($this->snapshot_enabled && isset($this->capacities[$key])) return $this->capacities[$key];

        $capacity = $this->calculateIntervalCapacity($resource, $start, $end, $timezone, $exclude_booking_id);
        if ($this->snapshot_enabled) $this->capacities[$key] = $capacity;

        return $capacity;
    }

    private function calculateIntervalCapacity(
        Resource $resource,
        DateTime $start,
        DateTime $end,
        DateTimeZone $timezone,
        int $exclude_booking_id
    ): int
    {
        if ($this->appointment_scan) return $this->appointmentIntervalCapacity($resource, $start, $end, $timezone, $exclude_booking_id);

        $capacity = $this->configuredIntervalCapacity($resource, $start, $end, $timezone,
            $this->resourceAvailability($resource->id()), $this->resourceExceptions($resource->id()));
        if (!$capacity || $this->configuration_only) return $capacity;

        return max(0, $capacity - $this->bookedCapacity($resource->id(), $start, $end, $exclude_booking_id));
    }

    /**
     * Evaluate canonical windows and exceptions for persisted or proposed resource configuration.
     * @param AvailabilityWindow[] $availability
     * @param ExceptionPeriod[] $exceptions
     */
    public function configuredIntervalCapacity(
        Resource $resource,
        DateTime $start,
        DateTime $end,
        DateTimeZone $timezone,
        array $availability,
        array $exceptions
    ): int
    {
        $start_local = (clone $start)->setTimezone($timezone);
        $end_local = (clone $end)->setTimezone($timezone);
        $capacity = null;
        foreach ($this->segments($start_local, $end_local) as [$segment_start, $segment_end])
        {
            $segment_capacity = $this->segmentCapacity($resource, $segment_start, $segment_end, $availability, $exceptions, $timezone);
            $capacity = $capacity === null ? $segment_capacity : min($capacity, $segment_capacity);
            if ($capacity <= 0) return 0;
        }

        return (int) ($capacity ?? 0);
    }

    /** Exact occupancy for appointment intervals, including changes inside a long service. */
    private function appointmentIntervalCapacity(Resource $resource, DateTime $start, DateTime $end, DateTimeZone $timezone, int $exclude_booking_id): int
    {
        $points = $this->appointmentBoundaries($start, $end, $timezone,
            $this->resourceAvailability($resource->id()), $this->resourceExceptions($resource->id()));

        $range = $this->resource_record_ranges[$resource->id()] ?? null;
        if ($this->configuration_only) $records = [];
        else if ($this->snapshot_enabled && $range && $range[0] <= $start->format(DateTimeFormat::tech()) && $range[1] >= $end->format(DateTimeFormat::tech()))
            $records = $this->resource_records[$resource->id()];
        else
        {
            $occupancy = (new SupplementalAllocations($this->db))->capacityQuery([$resource->id()],
                $start->format(DateTimeFormat::tech()), $end->format(DateTimeFormat::tech()), $exclude_booking_id);
            $records = $this->db->getResults($occupancy);
            $this->requireSearchRead();
        }

        foreach ($records as $record)
        {
            $this->addBoundary($points, new DateTime($record->session_starts_at, new DateTimeZone('UTC')), $start, $end);
            $this->addBoundary($points, new DateTime($record->session_ends_at, new DateTimeZone('UTC')), $start, $end);
        }

        ksort($points);
        $points = array_values($points);
        $capacity = PHP_INT_MAX;
        $this->appointment_scan = false;
        try
        {
            for ($i = 0; $i < count($points) - 1; $i++)
            {
                $capacity = min($capacity, $this->intervalCapacity($resource, $points[$i], $points[$i + 1], $timezone, $exclude_booking_id));
                if (!$capacity) break;
            }
        }
        finally { $this->appointment_scan = true; }

        return $capacity === PHP_INT_MAX ? 0 : $capacity;
    }

    /**
     * @param AvailabilityWindow[] $windows
     * @param ExceptionPeriod[] $exceptions
     * @param list<array{int, int, int, DateTimeZone, bool}> $allocations UTC bounds, units, zone and appointment mode.
     */
    public function preservesAllocatedCapacity(Resource $resource, array $windows, array $exceptions, array $allocations): bool
    {
        $occupancy = new AllocationOccupancy($allocations);
        $appointments = [];
        foreach ($allocations as [$from, $until, , $zone, $appointment])
        {
            if ($appointment)
            {
                $appointments[$zone->getName()][] = [$from, $until];
            }
            else if ($this->configuredIntervalCapacity($resource, new DateTime('@' . $from), new DateTime('@' . $until),
                $zone, $windows, $exceptions) < $occupancy->overlappingUnits($from, $until))
            {
                return false;
            }
        }

        foreach ($appointments as $zoneName => $ranges)
        {
            $zone = new DateTimeZone((string) $zoneName);
            $fits = function (int $from, int $until, int $units) use ($resource, $zone, $windows, $exceptions): bool
            {
                return $this->configuredIntervalCapacity($resource, new DateTime('@' . $from), new DateTime('@' . $until),
                    $zone, $windows, $exceptions) >= $units;
            };

            // Whole bands have the same configured capacity for every appointment in this zone.
            // Record each failing interior band once across the sorted union of appointment ranges.
            sort($ranges);
            $shortfalls = [];
            $next = 0;
            foreach ($ranges as [$from, $until])
            {
                [$first, $last] = $occupancy->bands($from, $until);
                for ($band = max($first + 1, $next); $band < $last; $band++)
                    if (!$fits($occupancy->point($band), $occupancy->point($band + 1), $occupancy->units($band)))
                        $shortfalls[] = $band;
                $next = max($next, $last);
            }

            foreach ($ranges as [$from, $until])
            {
                // Keep each appointment's canonical local boundaries. Only its clipped edge
                // bands need separate evaluation. Its full interior bands use the index.
                $points = $this->appointmentBoundaries(new DateTime('@' . $from), new DateTime('@' . $until), $zone, $windows, $exceptions);
                ksort($points, SORT_NUMERIC);
                $bounds = array_keys($points);
                $end = count($bounds) - 1;
                for ($index = 0; $index < $end; $index++)
                {
                    $left = $bounds[$index];
                    $right = $bounds[$index + 1];
                    [$first, $last] = $occupancy->bands($left, $right);
                    if ($first === $last)
                    {
                        if (!$fits($left, $right, $occupancy->units($first))) return false;
                        continue;
                    }

                    if (!$fits($left, $occupancy->point($first + 1), $occupancy->units($first))
                        || !$fits($occupancy->point($last), $right, $occupancy->units($last)))
                        return false;

                    $shortfall = AllocationOccupancy::lowerBound($shortfalls, $first + 1);
                    if (($shortfalls[$shortfall] ?? $last) < $last) return false;
                }
            }
        }

        return true;
    }

    /**
     * @param array<mixed> $exceptions
     * @param array<mixed> $windows
     * @return array<mixed>
     */
    private function appointmentBoundaries(DateTime $start, DateTime $end, DateTimeZone $zone, array $windows, array $exceptions): array
    {
        $points = [$start->getTimestamp() => clone $start, $end->getTimestamp() => clone $end];
        $day = (clone $start)->setTimezone($zone)->setTime(0, 0);
        while ($day < $end)
        {
            foreach ($windows as $window)
            {
                $date = $day->format('Y-m-d') . ' ';
                $this->addBoundary($points, new DateTime($date . $window->startsAt(), $zone), $start, $end);
                $this->addBoundary($points, new DateTime($date . $window->endsAt(), $zone), $start, $end);
            }

            $this->addBoundary($points, $day->modify('+1 day'), $start, $end);
        }

        foreach ($exceptions as $exception)
            foreach ($this->exceptionInterval($exception, $zone) as $point)
                $this->addBoundary($points, $point, $start, $end);
        return $points;
    }

    /** @param array<mixed> $points */
    private function addBoundary(array &$points, DateTime $point, DateTime $start, DateTime $end): void
    {
        if ($point > $start && $point < $end)
            $points[$point->getTimestamp()] = (clone $point)->setTimezone(new DateTimeZone('UTC'));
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

        $occupancy = (new SupplementalAllocations($this->db))->capacityQuery([$resource_id], $from, $until, $exclude_booking_id);
        $booked = $this->db->getVar("SELECT COALESCE(SUM(resource_units),0) FROM ($occupancy) occupancy");
        $this->requireSearchRead();
        return max(0, absint($booked));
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
