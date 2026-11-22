<?php

namespace DayTidy\Application;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use DayTidy\Booking\Appointments;
use DayTidy\Booking\Draft;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Entities\Offering;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\Sessions\Session;

/** @phpstan-import-type SelectionItem from Selection */
final class BookingSelection
{
    public const MODES = ['separate', 'same_time', 'back_to_back'];

    /** @return array{0: Draft, 1: Selection} */
    public function prepare(Offering $offering, Selection $selection, ?string $reference = null, int $excludedBooking = 0): array
    {
        if ($offering->id() !== $selection->offeringId()) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $method = $offering->getBookingMethod();
        $independent = Appointments::enabled($offering, $method);
        $mode = $selection->mode();
        if (($mode !== null && (!$independent || !in_array($mode, self::MODES, true)))
            || !in_array($method, BookingMethods::types(), true)
            || !in_array($method, [BookingMethods::OPTION_SESSION, BookingMethods::SESSION_OPTION, BookingMethods::DATE_TIME_OPTION], true))
        {
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        }

        $draft = (new Draft($reference === null ? [] : ['id' => $reference]))->setOffering($offering)
            ->setBookingMethod($method)->setCoupon($selection->coupon());
        if ($excludedBooking) $draft->setAvailabilityExcludedBookingId($excludedBooking);
        $engine = AvailabilityEngine::snapshot();
        $options = $resources = $option_sessions = $appointments = $days = $shared = [];
        /** @var list<SelectionItem> $items */
        $items = [];
        foreach ($selection->items() as $item)
        {
            $id = $item['option_id'];
            $quantity = $item['quantity'];
            $option = $offering->getOptions()->get($id);
            $resource = $item['resource_id'] ?? 0;
            if (!$option || ($independent && $quantity !== 1) || $quantity > intdiv(PHP_INT_MAX, max(1, $option->seats())))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $seats = $quantity * max(1, $option->seats());
            if (isset($item['seats']) && $item['seats'] !== $seats)
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $customer_choice = $option->requiresResource() && $option->resourceSelectionMode() === ResourceSelectionModes::CUSTOMER;
            if (($resource && !isset(self::publicResources($offering, $option, $engine)[$resource]))
                || ($customer_choice && !$independent && !$resource))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);

            $date = TimeRange::instant($item['session_starts_at']);
            $start = $date->format('Y-m-d H:i:s');
            $local_day = $date->setTimezone($offering->getTimeZone())->format('Y-m-d');
            if (!isset($days[$local_day]))
            {
                $days[$local_day] = [];
                $day_start = new DateTime($local_day, $offering->getTimeZone());
                $day_end = (clone $day_start)->modify('+1 day');
                foreach ($offering->getRangeSessions($day_start, $day_end, false) as $session)
                    $days[$local_day][$session->startDateTime('Y-m-d H:i:s', new DateTimeZone('UTC'))] = $session;
            }

            $session = $days[$local_day][$start] ?? null;
            if (!$session || $session->getEnd()->getTimestamp() <= time() || ($independent && $date->getTimestamp() <= time()))
                throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE);

            $end = self::end($date, $session, $option);
            if (isset($item['session_ends_at']) && TimeRange::instant($item['session_ends_at']) != $end)
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);

            if ($independent)
            {
                $ordinal = $options[$id] = ($options[$id] ?? 0) + 1;
                $appointments[$id . '_' . $ordinal] = ['option_id' => $id, 'start' => $start, 'preferred_resource_id' => $resource];
            }
            else
            {
                if (isset($option_sessions[$id][$start]) || (isset($options[$id]) && ($options[$id] !== $quantity || $resources[$id] !== $resource)))
                    throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                $options[$id] = $quantity;
                $resources[$id] = $resource;
                $option_sessions[$id][$start] = $start;
                $shared[$start] = $start;
            }

            $normalized = [
                'option_id' => $id, 'quantity' => $quantity, 'seats' => $seats,
                'session_starts_at' => self::timestamp($date), 'session_ends_at' => self::timestamp($end),
            ];
            if ($resource) $normalized['resource_id'] = $resource;
            $items[] = $normalized;
        }

        ksort($options, SORT_NUMERIC);
        $remaining_rows = PHP_INT_MAX;
        foreach ($items as $item)
        {
            if ($item['quantity'] > $remaining_rows) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $remaining_rows -= $item['quantity'];
        }

        $remaining_units = PHP_INT_MAX;
        foreach ($options as $id => $quantity)
        {
            $option = $offering->getOptions()->get($id);
            $maximum = self::maximum($offering, $option, $engine, $independent);
            if (($independent && $quantity < $option->minToBuy()) || $quantity > $maximum
                || $quantity > intdiv($remaining_units, max(1, $option->seats())))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $remaining_units -= $quantity * max(1, $option->seats());
        }

        $draft->setOptions($options);
        if ($independent)
        {
            $draft->enableAppointments()->setAppointments($appointments)->setAppointmentMode($mode ?? 'separate');
            $draft->getAppointments();
            $mode = $draft->getAppointmentMode();
        }
        else
        {
            ksort($shared);
            foreach ($option_sessions as &$sessions) ksort($sessions);
            unset($sessions);
            if ($method === BookingMethods::DATE_TIME_OPTION && count($shared) !== 1)
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            if ($method !== BookingMethods::OPTION_SESSION)
            {
                foreach ($option_sessions as $sessions)
                    if ($sessions !== $shared) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            }

            $draft->setSessions(array_values($shared))->setResources(array_filter($resources));
            if ($method === BookingMethods::OPTION_SESSION) $draft->setOptionSessions($option_sessions);
            if ($method === BookingMethods::DATE_TIME_OPTION)
            {
                $date = (new DateTimeImmutable(reset($shared), new DateTimeZone('UTC')))->setTimezone($offering->getTimeZone());
                $draft->setDate($date->format('Y-m-d'))->setTime($date->format('H:i:s'));
            }

            usort($items, static function (array $a, array $b): int
            {
                return ($a['option_id'] <=> $b['option_id']) ?: strcmp($a['session_starts_at'], $b['session_starts_at']);
            });
        }

        return [$draft, new Selection($offering->id(), $selection->gateway(), $items, $draft->getCoupon(), $mode)];
    }

    public static function maximum(Offering $offering, OfferingOption $option, AvailabilityEngine $engine, bool $independent): int
    {
        if ($independent) return Appointments::quantityLimit($offering, $option, $engine);
        if (!$option->hasMaxToBuy() && $option->requiresResource()
            && $option->capacityBehavior() === OptionCapacityBehaviors::RESOURCE_CAPACITY)
            return $engine->capacityUpperBound($offering, $option);

        return $option->maxToBuy();
    }

    /** @return array<int, array{resource_id: int, label: string}> */
    public static function publicResources(Offering $offering, OfferingOption $option, AvailabilityEngine $engine): array
    {
        if (!$option->requiresResource() || $option->resourceSelectionMode() !== ResourceSelectionModes::CUSTOMER) return [];
        $resources = [];
        foreach ($engine->resourcesForOption($offering, $option) as $resource)
        {
            $label = wp_html_excerpt($resource->name(), 500);
            $resources[$resource->id()] = ['resource_id' => $resource->id(), 'label' => $label === '' ? __('Resource', 'daytidy') : $label];
        }

        return $resources;
    }

    public static function end(DateTimeImmutable $start, Session $session, OfferingOption $option): DateTimeImmutable
    {
        return $option->durationMinutes()
            ? $start->add(new DateInterval('PT' . $option->durationMinutes() . 'M'))
            : DateTimeImmutable::createFromMutable($session->getEnd());
    }

    public static function timestamp(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
