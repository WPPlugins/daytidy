<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\Configuration\Command;
use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\Configuration\Input;
use DayTidy\Application\Configuration\OfferingChanges;
use DayTidy\Application\Configuration\Schedule;
use DayTidy\Application\Configuration\Transaction;
use DayTidy\Application\Configuration\WriteAccess;
use DayTidy\Application\ConfigurationQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Records;
use DayTidy\Config;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Db;
use DayTidy\Entities\Offering;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Resources\AvailabilityEngine;

final class LiveOffering
{
    private Db $db;
    private WriteAccess $actor;
    private OfferingChanges $changes;

    public function __construct(Db $db, WriteAccess $actor)
    {
        $this->db = $db;
        $this->actor = $actor;
        $this->changes = new OfferingChanges($db, new Transaction($db));
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function inspect(int $id, array $values): array
    {
        Input::object($values, ['booking', 'options', 'schedule'], 'values');
        $view = (new ConfigurationQueries($this->db))->offering($this->actor, $id, true);
        $command = Command::patchOffering('live-offering', $id, $view->revisionId(), $values);
        $plan = $this->changes->plan($this->actor, $command, $view, null, true);
        $rows = $this->allocations($id);
        $offering = new Offering($id, Config::general());
        $engine = new AvailabilityEngine(null, $this->db);
        $resources = [];
        foreach ($offering->getOptions()->all() as $option)
        {
            foreach ($engine->resourcesForOption($offering, $option) as $resource) $resources[] = $resource->id();
            $resources = array_merge($resources, $option->requiredResourceIds());
        }

        foreach ($plan['pools'] as $pool) $resources = array_merge($resources, $pool);
        foreach ($plan['pools'] as $optionId => $pool)
            $resources = array_merge($resources, $plan['payload']['options'][$optionId]['scheduling']['required_resource_ids'] ?? []);
        foreach ($rows as $row)
            if ($row['resource_id']) $resources[] = (int) $row['resource_id'];
        $resources = array_values(array_unique($resources));
        sort($resources, SORT_NUMERIC);
        $before = $plan['before'];
        $after = $plan['after'];
        $bookings = array_values(array_unique(array_column($rows, 'booking_post_id')));
        // The allocation query already excludes expired registration holds.
        $holds = array_values(array_unique(array_column(array_filter($rows,
            static fn(array $row): bool => $row['status'] === BookingPost::PENDING_REGISTRATION), 'booking_post_id')));
        $checkout = new CheckoutReservation();
        foreach (array_diff($bookings, $holds) as $booking)
            if ($checkout->isOpen((int) $booking)) $holds[] = $booking;

        $conflict = null;
        if (!$rows && CheckoutReservation::hasActiveHoldForOffering($this->db, $id, false)) $conflict = 'booking_conflict';

        if (!$conflict && $rows && !$this->preserves($offering, $plan, $rows, $holds, $engine))
            $conflict = 'booking_conflict';
        $revision = hash('sha256', serialize([$view->revisionId(), EditorRevision::offering($id), $plan['dependencies'], $rows, $holds, $resources]));
        $effects = ['affected_booking_count' => count(array_diff($bookings, $holds)),
            'affected_hold_count' => count($holds), 'requires_confirmation' => true, 'warnings' => $plan['warnings']];
        return compact('id', 'command', 'plan', 'before', 'after', 'resources', 'revision', 'effects', 'conflict');
    }

    /**
     * @param array<mixed> $prepared
     * @return array<mixed>
     */
    public function write(array $prepared, callable $trackPost, callable $trackTerm): array
    {
        $id = $prepared['id'];
        $saved = $this->changes->save($prepared['command'], $prepared['plan'], $trackPost, $this->actor, $trackTerm);
        $this->changes->verify($id, $prepared['plan'], $saved['taxonomy_state']);
        $payload = $prepared['plan']['payload'];
        if (isset($payload['options']) && get_post_meta($id, 'daytidy_offering_options', true) !== $payload['options'])
            throw new ServiceError('configuration_conflict');
        if (isset($payload['booking']))
        {
            $handler = new \DayTidy\Modules\Booking\Offering\Handlers\Options();
            if (get_post_meta($id, 'daytidy_booking', true) !== $handler->get(['booking' => $payload['booking']]))
                throw new ServiceError('configuration_conflict');
        }

        if (get_post_status($id) !== 'publish') throw new ServiceError('configuration_conflict');
        EditorRevision::advanceOffering($id);
        return (new ConfigurationQueries($this->db))->offering($this->actor, $id, true)->projection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function allocations(int $id): array
    {
        $capacity = Records::ACTIVE_CAPACITY;
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT id, booking_post_id, option_id, resource_id, quantity, capacity_units, resource_units,
              session_starts_at, session_ends_at, session_visible_starts_at, session_visible_ends_at, appointment_id, status, hold_until
             FROM #__daytidy_booking_lines WHERE offering_id=%d AND session_ends_at > UTC_TIMESTAMP()
             AND {$capacity} ORDER BY id LIMIT 501", $id
        ), ARRAY_A);
        if ($this->db->wpdb()->last_error) throw new ServiceError('temporarily_unavailable');
        if (count($rows) > 500) throw new ServiceError('browser_required');
        return $rows;
    }

    /**
     * @param array<mixed> $plan
     * @param array<mixed> $rows
     * @param array<mixed> $holds
     */
    private function preserves(Offering $offering, array $plan, array $rows, array $holds, AvailabilityEngine $engine): bool
    {
        $payload = $plan['payload'];
        if (isset($payload['booking']) && $plan['before']['booking'] !== $plan['after']['booking']) return false;

        $ranges = null;
        $candidateStarts = [];
        if (isset($payload['schedule']))
        {
            if ($offering->getTimeZone()->getName() !== $plan['schedule_timezone']) return false;
            $ranges = Schedule::utcRanges($payload['schedule'], $plan['schedule_timezone']);
            if (Schedule::intraday($payload['schedule']['freq'])) $candidateStarts = array_fill_keys(array_column($ranges, 0), true);
        }

        $used = [];
        foreach ($rows as $row)
        {
            $id = (int) $row['option_id'];
            $old = $offering->getOptions()->get($id);
            if (!$old) return false;
            $option = isset($payload['options'][$id]) ? new OfferingOption($offering, $payload['options'][$id]) : $old;
            $resource = (int) $row['resource_id'];
            $quantity = (int) $row['quantity'];
            if ($old->durationMinutes() !== $option->durationMinutes()
                || $old->bufferBeforeMinutes() !== $option->bufferBeforeMinutes()
                || $old->bufferAfterMinutes() !== $option->bufferAfterMinutes()
                || $old->seats() !== $option->seats() || $old->capacityBehavior() !== $option->capacityBehavior()
                || $quantity < $option->minToBuy() || ($option->hasMaxToBuy() && $quantity > $option->maxToBuy()))
                return false;
            if (in_array($row['booking_post_id'], $holds, true) && $old->price() !== $option->price()) return false;
            if ($option->requiresResource() !== $old->requiresResource()
                || $option->requiredResourceIds() !== $old->requiredResourceIds()) return false;
            if ($resource)
            {
                $eligible = array_map(static fn($item): int => $item->id(), $engine->resourcesForOption($offering, $option));
                if (!in_array($resource, $eligible, true)) return false;
            }

            if ($ranges !== null)
            {
                // Independent appointments use the recurrence start as a candidate
                // and retain their service duration and occupied buffer interval.
                if ($candidateStarts && $row['appointment_id'] !== null)
                {
                    if (!isset($candidateStarts[$row['session_visible_starts_at']])) return false;
                }
                else if (!$this->withinSchedule($row, $ranges)) return false;
            }

            if ($option->capacityBehavior() === OptionCapacityBehaviors::RESOURCE_CAPACITY) continue;
            $bucket = $id . '|' . $row['session_visible_starts_at'];
            $used[$bucket] = ($used[$bucket] ?? 0) + $quantity;
            if ($used[$bucket] > $option->capacity()) return false;
        }

        return true;
    }

    /**
     * @param array<mixed> $row
     * @param array<mixed> $ranges
     */
    private function withinSchedule(array $row, array $ranges): bool
    {
        foreach ($ranges as [$start, $end])
        {
            if ($row['appointment_id'] !== null)
            {
                if ($row['session_starts_at'] >= $start && $row['session_ends_at'] <= $end) return true;
                continue;
            }

            if ($row['session_visible_starts_at'] === $start && $row['session_visible_ends_at'] === $end) return true;
        }

        return false;
    }
}
