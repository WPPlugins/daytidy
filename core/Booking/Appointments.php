<?php
namespace DayTidy\Booking;

use DayTidy\Data\BookingMethods;
use DayTidy\Data\OfferingTypes;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Data\ResourceTypes;
use DayTidy\Entities\Offering;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\Resources\Repository;
use DayTidy\Resources\Resource;
use DayTidy\Sessions\Session;
use DayTidy\Sessions\SessionLabel;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Exception;

/** Independent, quantity-one appointments within one booking. */
class Appointments
{
    private Draft $draft;
    private AvailabilityEngine $engine;
    /** @var array<string, Session[]> */
    private array $days = [];
    /** @var array<string, bool> */
    private array $session_starts = [];

    public function __construct(Draft $draft, ?AvailabilityEngine $engine = null)
    {
        $this->draft = $draft;
        $this->engine = ($engine ?? AvailabilityEngine::snapshot())->forAppointments();
    }

    public static function enabled(Offering $offering, string $method): bool
    {
        $options = get_post_meta($offering->id(), 'daytidy_booking', true);
        return $method === BookingMethods::OPTION_SESSION
            && $offering->getType() === OfferingTypes::APPOINTMENT
            && is_array($options) && !empty($options['independent_appointments']);
    }

    /** @return array<string, mixed[]> */
    public function items(): array
    {
        return $this->draft->getAppointments();
    }

    public static function quantityLimit(Offering $offering, OfferingOption $option, ?AvailabilityEngine $engine = null): int
    {
        if ($option->hasMaxToBuy()) return $option->maxToBuy();
        if ($option->requiresResource() && $option->capacityBehavior() === OptionCapacityBehaviors::RESOURCE_CAPACITY)
            return ($engine ?? AvailabilityEngine::snapshot())->capacityUpperBound($offering, $option, true);

        return $option->capacity();
    }

    /** @return string[] */
    public function quantityErrors(): array
    {
        $errors = [];
        if ($this->draft->invalidSelectedOptionIds()) $errors[] = __('One or more selected services no longer belong to this offering. Please choose again.', 'daytidy');
        $offering = $this->draft->getOffering();
        foreach ($this->draft->getOptions() as $id => $quantity)
        {
            if (!$quantity) continue;
            $option = $offering->getOptions()->get((int) $id);
            if (!$option || $quantity < $option->minToBuy()
                || $quantity > self::quantityLimit($offering, $option, $this->engine))
            {
                $errors[] = __('Please choose a permitted quantity for each service.', 'daytidy');
            }
        }

        if (!$this->draft->getTotalOptions()) $errors[] = __('Please select at least one service.', 'daytidy');
        return array_values(array_unique($errors));
    }

    /** @return array<int, string> */
    public function staff(string $item_id = ''): array
    {
        return array_map(static fn(Resource $resource): string => $resource->name(), $this->eligibleStaff($item_id));
    }

    /** @return array<int, Resource> */
    public function eligibleStaff(string $item_id = ''): array
    {
        $staff = null;
        foreach ($this->items() as $id => $item)
        {
            if ($item_id !== '' && $id !== $item_id) continue;
            $option = $this->draft->getOffering()->getOptions()->get($item['option_id']);
            if (!$option || !$option->requiresResource()) continue;
            $eligible = [];
            foreach ($this->engine->resourcesForOption($this->draft->getOffering(), $option) as $resource)
            {
                $eligible[$resource->id()] = $resource;
            }

            $staff = $staff === null ? $eligible : array_intersect_key($staff, $eligible);
        }

        return $staff ?? [];
    }

    public function resourceLabel(string $item_id = ''): string
    {
        $types = [];
        foreach ($this->eligibleStaff($item_id) as $resource)
        {
            $types[$resource->type()] = true;
        }

        $type = count($types) === 1 ? (string) array_key_first($types) : ResourceTypes::GENERIC;
        $labels = ResourceTypes::get();
        return $type !== ResourceTypes::GENERIC ? ($labels[$type] ?? __('Resource', 'daytidy')) : __('Resource', 'daytidy');
    }

    /**
     * @param mixed[] $item
     * @return DateTimeImmutable[]
     */
    public function interval(array $item): array
    {
        $offering = $this->draft->getOffering();
        $option = $offering->getOptions()->get($item['option_id']);
        $start = new DateTimeImmutable($item['start'], new DateTimeZone('UTC'));
        $session = $option->durationMinutes() ? null : Session::getByTimestamp($item['start'], $offering);
        $end = $option->durationMinutes()
            ? $start->add(new DateInterval('PT' . $option->durationMinutes() . 'M'))
            : ($session ? DateTimeImmutable::createFromMutable(clone $session->getEnd()) : $start->add($offering->getInterval()));
        return [
            $start->sub(new DateInterval('PT' . $option->bufferBeforeMinutes() . 'M')),
            $end->add(new DateInterval('PT' . $option->bufferAfterMinutes() . 'M')),
            $end,
        ];
    }

    /** @return Session[] */
    private function day(string $start): array
    {
        $offering = $this->draft->getOffering();
        $local = (new DateTime($start, new DateTimeZone('UTC')))->setTimezone($offering->getTimeZone());
        $key = $local->format('Y-m-d');
        if (!isset($this->days[$key]))
        {
            $from = new DateTime($key . ' 00:00:00', $offering->getTimeZone());
            $this->days[$key] = $offering->getRangeSessions($from, (clone $from)->modify('+1 day'), false);
            $this->engine->primeSessions($offering, $this->days[$key]);
            foreach ($this->days[$key] as $session)
                $this->session_starts[$session->startDateTime('Y-m-d H:i:s', new DateTimeZone('UTC'))] = true;
        }

        return $this->days[$key];
    }

    /** @param mixed[] $item */
    private function exists(array $item): bool
    {
        if (empty($item['start'])) return false;
        try
        {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $item['start'], new DateTimeZone('UTC'));
            if (!$date || $date->format('Y-m-d H:i:s') !== $item['start'] || $date->getTimestamp() <= time()) return false;
            if (!isset($this->session_starts[$item['start']])) $this->day($item['start']);
            return isset($this->session_starts[$item['start']]);
        }
        catch (Exception $e) { return false; }
    }

    /**
     * Resolve the whole selection without trusting submitted allocations.
     *
     * @param array<string, mixed[]> $items
     * @param string[] $fixed_ids
     * @return array<string, mixed[]>|null
     */
    public function resolve(array $items, bool $preserve = false, array $fixed_ids = []): ?array
    {
        $offering = $this->draft->getOffering();
        $requirements = [];
        $counts = [];
        $supplemental = false;
        foreach ($items as $id => $item)
        {
            if (!$this->exists($item)) return null;
            $option = $offering->getOptions()->setSessions([$item['start']])->get($item['option_id']);
            if (!$option) return null;
            $option->setAvailabilityEngine($this->engine)->setAvailabilityExcludedBookingId($this->draft->availabilityExcludedBookingId());
            if (!$option->isAvailable(1)) return null;
            $required = $option->requiredResourceIds();
            if (!empty($item['required_resource_ids']) && $required !== $item['required_resource_ids'] && $preserve) return null;
            if ($required) $items[$id]['required_resource_ids'] = $required;
            else unset($items[$id]['required_resource_ids']);
            $supplemental = $supplemental || (bool) $required;
            $key = $item['option_id'] . ':' . $item['start'];
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            if ($option->capacityBehavior() !== OptionCapacityBehaviors::RESOURCE_CAPACITY
                && $counts[$key] > $option->optionRemaining()) return null;
            $preferred = $option->resourceSelectionMode() === ResourceSelectionModes::CUSTOMER
                ? absint($item['preferred_resource_id'] ?? 0) : 0;
            if ($preserve || in_array($id, $fixed_ids, true))
            {
                $assigned = absint($item['resource_id'] ?? 0);
                if ($option->requiresResource() && !$assigned) return null;
                if ($preferred && $preferred !== $assigned) return null;
                $preferred = $assigned;
            }

            $candidates = $option->requiresResource()
                ? $this->engine->availableResourceIds($offering, $option, $item['start'], 1, $this->draft->availabilityExcludedBookingId()) : [0];
            if ($preferred) $candidates = array_values(array_intersect($candidates, [$preferred]));
            else if (!empty($item['resource_id']) && in_array($item['resource_id'], $candidates, true))
                $candidates = array_values(array_unique(array_merge([$item['resource_id']], $candidates)));
            if (!count($candidates)) return null;
            $requirements[$id] = $candidates;
        }

        // Try the most constrained appointments first.
        uasort($requirements, static fn(array $a, array $b): int => count($a) <=> count($b));
        if ($this->draft->getAppointmentMode() === 'same_time' && !$supplemental) return $this->matchDistinctResources($items, $requirements);

        return $this->match($items, $requirements, []);
    }

    /**
     * Same-start appointments use distinct resources, so capacity checks for
     * individual candidates are sufficient. Find a complete bipartite match.
     *
     * @param array<string, mixed[]> $items
     * @param array<string, int[]> $requirements
     * @return array<string, mixed[]>|null
     */
    private function matchDistinctResources(array $items, array $requirements): ?array
    {
        $owners = [];
        foreach ($requirements as $id => $candidates)
        {
            if ($candidates === [0])
            {
                $items[$id]['resource_id'] = 0;
                continue;
            }

            $visited = [];
            if (!$this->assignDistinctResource($id, $requirements, $owners, $visited)) return null;
        }

        foreach ($owners as $resource_id => $id) $items[$id]['resource_id'] = $resource_id;

        return $items;
    }

    /**
     * @param array<string, int[]> $requirements
     * @param array<int, string> $owners
     * @param array<int, bool> $visited
     */
    private function assignDistinctResource(string $id, array $requirements, array &$owners, array &$visited): bool
    {
        // Prefer an available resource before rearranging an existing assignment.
        foreach ($requirements[$id] as $resource_id)
        {
            if (isset($visited[$resource_id]) || isset($owners[$resource_id])) continue;
            $owners[$resource_id] = $id;
            return true;
        }

        foreach ($requirements[$id] as $resource_id)
        {
            if (isset($visited[$resource_id])) continue;
            $visited[$resource_id] = true;
            if (!$this->assignDistinctResource($owners[$resource_id], $requirements, $owners, $visited)) continue;
            $owners[$resource_id] = $id;
            return true;
        }

        return false;
    }

    /**
     * @param array<string, mixed[]> $items
     * @param array<string, int[]> $remaining
     * @param array<string, int> $assigned
     * @return array<string, mixed[]>|null
     */
    private function match(array $items, array $remaining, array $assigned): ?array
    {
        if (!count($remaining)) return $items;
        $id = (string) array_key_first($remaining);
        $candidates = $remaining[$id];
        unset($remaining[$id]);
        foreach ($candidates as $resource_id)
        {
            if ($resource_id && $this->draft->getAppointmentMode() === 'same_time' && in_array($resource_id, $assigned, true)) continue;
            if ($resource_id && $this->draft->getAppointmentMode() === 'back_to_back'
                && count(array_filter($assigned)) && !in_array($resource_id, $assigned, true)) continue;
            $next = $items;
            $next[$id]['resource_id'] = $resource_id;
            $partial = array_intersect_key($next, $assigned + [$id => $resource_id]);
            if (!$this->engine->appointmentAllocationsFit($this->draft->getOffering(), $partial, $this->draft->availabilityExcludedBookingId())) continue;
            $result = $this->match($next, $remaining, $assigned + [$id => $resource_id]);
            if ($result !== null) return $result;
        }

        return null;
    }

    /**
     * Check a session already loaded from this offering's canonical schedule.
     * @return array<mixed>|null
     */
    public function sessionSuggestion(Session $session, string $item_id): ?array
    {
        $start = $session->startDateTime('Y-m-d H:i:s', new DateTimeZone('UTC'));
        $this->session_starts[$start] = true;
        return $this->suggestion($start, $item_id);
    }

    /**
     * Build a coordinated suggestion without changing the draft.
     *
     * @return array<string, mixed[]>|null
     */
    public function suggestion(string $start, string $item_id = ''): ?array
    {
        $items = $this->items();
        if (!count($items)) return null;
        $mode = $this->draft->getAppointmentMode();
        if ($mode === 'separate')
        {
            if (!isset($items[$item_id])) return null;
            $items[$item_id]['start'] = $start;
            // Other incomplete items are not yet constraints.
            $ready = array_filter($items, static fn(array $item): bool => $item['start'] !== '');
            $fixed_ids = array_keys(array_filter($ready, static fn(array $item): bool => !empty($item['resource_id'])));
            $fixed_ids = array_values(array_diff($fixed_ids, [$item_id]));
            $resolved = $this->resolve($ready, false, $fixed_ids);
            return $resolved === null ? null : array_replace($items, $resolved);
        }

        if ($mode === 'same_time')
        {
            foreach ($items as &$item) $item['start'] = $start;
            unset($item);
            return $this->resolve($items);
        }

        $common = array_keys($this->staff());
        $resource_items = array_filter($items, function(array $item): bool
        {
            $option = $this->draft->getOffering()->getOptions()->get($item['option_id']);
            return $option && $option->requiresResource();
        });
        if (!count($resource_items)) $common = [0];
        foreach ($resource_items as $item)
        {
            $option = $this->draft->getOffering()->getOptions()->get($item['option_id']);
            $preferred = $option->resourceSelectionMode() === ResourceSelectionModes::CUSTOMER ? absint($item['preferred_resource_id'] ?? 0) : 0;
            if ($preferred) $common = array_values(array_intersect($common, [$preferred]));
        }

        $timezone = $this->draft->getOffering()->getTimeZone();
        $day = (new DateTimeImmutable($start, new DateTimeZone('UTC')))->setTimezone($timezone)->format('Y-m-d');
        $day_start = new DateTimeImmutable($day . ' 00:00:00', $timezone);
        $day_end = $day_start->modify('+1 day');
        foreach ($common as $resource_id)
        {
            $next = $items;
            $previous_end = null;
            foreach ($next as $id => &$item)
            {
                $option = $this->draft->getOffering()->getOptions()->get($item['option_id']);
                $found = false;
                foreach ($this->day($start) as $session)
                {
                    $candidate = (clone $session->getStart())->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                    if ($previous_end === null && $candidate !== $start) continue;
                    $item['start'] = $candidate;
                    [$from, $until, $visible_end] = $this->interval($item);
                    if ($previous_end !== null && $from < $previous_end) continue;
                    if ($from < $day_start || $until > $day_end) continue;
                    $item['resource_id'] = $option->requiresResource() ? $resource_id : 0;
                    if (!$this->resolve([$id => $item], true)) continue;
                    $previous_end = $until;
                    $found = true;
                    break;
                }

                if (!$found) break;
            }

            unset($item);
            if ($found && $this->resolve($next, true) !== null) return $next;
        }

        return null;
    }

    /** Fill unassigned items and coordinated suggestions without replacing confirmed intervals. */
    public function calculate(): void
    {
        $items = $this->items();
        if (!$items) return;
        if ($this->draft->getAppointmentMode() === 'separate')
        {
            $ready = array_filter($items, static fn(array $item): bool => $item['start'] !== '');
            $fixed = array_keys(array_filter($ready, static fn(array $item): bool => !empty($item['resource_id'])));
            $resolved = $this->resolve($ready, false, $fixed);
            if ($resolved !== null) $this->draft->setAppointments(array_replace($items, $resolved));
            return;
        }

        $first = reset($items);
        if ($first['start'] !== '' && count(array_filter($items, static fn(array $item): bool => $item['start'] === '')))
        {
            $suggestion = $this->suggestion($first['start'], $first['id']);
            if ($suggestion !== null) $this->draft->setAppointments($suggestion);
        }
    }

    /** @return string[] */
    public function errors(bool $preserve = false): array
    {
        $errors = $this->quantityErrors();
        $items = $this->items();
        if (!$items) return array_merge($errors, [__('Please select an appointment.', 'daytidy')]);
        foreach ($items as $item)
        {
            if (!$this->exists($item)) return array_merge($errors, [__('Choose a valid future time for every appointment.', 'daytidy')]);
        }

        $mode = $this->draft->getAppointmentMode();
        if ($mode === 'same_time' && count(array_unique(array_column($items, 'start'))) !== 1)
            $errors[] = __('All appointments must start at the same time.', 'daytidy');
        if ($mode === 'back_to_back')
        {
            $end = null;
            $day = null;
            foreach ($items as $item)
            {
                [$from, $until, $visible_end] = $this->interval($item);
                $local_day = (new DateTimeImmutable($item['start'], new DateTimeZone('UTC')))->setTimezone($this->draft->getOffering()->getTimeZone())->format('Y-m-d');
                $day_start = new DateTimeImmutable($local_day . ' 00:00:00', $this->draft->getOffering()->getTimeZone());
                if (($end !== null && $from < $end) || ($day !== null && $day !== $local_day)
                    || $from < $day_start || $until > $day_start->modify('+1 day'))
                    $errors[] = __('Choose an ordered appointment sequence within one day, including service buffers.', 'daytidy');
                $end = $until;
                $day = $local_day;
            }
        }

        $fixed = array_keys(array_filter($items, static fn(array $item): bool => !empty($item['resource_id'])));
        $resolved = $this->resolve($items, $preserve, $fixed);
        if ($resolved === null) $errors[] = $mode === 'back_to_back' && !$this->staff() && count(array_filter($items, function(array $item): bool { return $this->draft->getOffering()->getOptions()->get($item['option_id'])->requiresResource(); }))
            ? __('No common staff member is eligible for all selected services. Choose separately or change your services.', 'daytidy')
            : __('The complete appointment selection is unavailable. Adjust the times or preferred staff; no appointments have been reserved.', 'daytidy');
        else if (!$errors) $this->draft->setAppointments($resolved);
        return array_values(array_unique($errors));
    }

    /** @return array<string, array{title: string, schedule: string, resource: string}> */
    public function summary(): array
    {
        $summary = [];
        $offering = $this->draft->getOffering();
        $repository = new Repository();
        foreach ($this->items() as $id => $item)
        {
            if ($item['start'] === '') continue;
            $option = $offering->getOptions()->get($item['option_id']);
            if (!$option) continue;
            try { $schedule = SessionLabel::render($item['start'], $offering, $option->durationMinutes()); }
            catch (Exception $e) { continue; }

            $resource = !empty($item['resource_id']) ? $repository->resource($item['resource_id']) : null;
            $summary[$id] = [
                'title' => $option->title(),
                'schedule' => $schedule,
                'resource' => $resource ? $resource->name() : '',
            ];
        }

        return $summary;
    }

    /** @return string[] */
    public function labels(): array
    {
        $labels = [];
        $offering = $this->draft->getOffering();
        $repository = new Repository();
        foreach ($this->items() as $id => $item)
        {
            $option = $offering->getOptions()->get($item['option_id']);
            if (!$option) continue;
            $label = $option->title();
            if ($item['start'] !== '')
            {
                try { $label .= ' · ' . SessionLabel::render($item['start'], $offering, $option->durationMinutes()); }
                catch (Exception $e) { continue; }
            }

            $resource = !empty($item['resource_id']) ? $repository->resource($item['resource_id']) : null;
            if ($resource) $label .= ' · ' . $resource->name();
            $labels[$id] = $label;
        }

        return $labels;
    }
}
