<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\BookingSelection;
use DayTidy\Application\Selection;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\Rescheduler;
use DayTidy\Entities\Booking;

final class Rescheduling
{
    private Bookings $bookings;
    public function __construct(Bookings $bookings) { $this->bookings = $bookings; }
    /**
     * @param array<mixed> $input
     * @return array<mixed>
     */
    public function inspect(array $input): array
    {
        $id = $input['booking_id'];
        $this->bookings->authorize($id);
        $service = new Rescheduler();
        $code = $service->eligibility($id, ['source' => 'owner_ability']);
        if ($code !== '') throw new ServiceError($code);
        $booking = new Booking($id);
        $old = $booking->getData();
        $offering = $booking->offering();
        if (!$offering) throw new ServiceError('offering_not_found');
        $items = $input['items'];
        foreach ($items as &$item)
        {
            $item['session_starts_at'] = Period::instant($item['session_starts_at'], $offering->getTimeZone())->format('Y-m-d\TH:i:s\Z');
            $quantity = $old->getOptions()[$item['option_id']] ?? 0;
            if (!$quantity) throw new ServiceError('option_mismatch');
            $item['quantity'] = $old->usesAppointments() ? 1 : (int) $quantity;
        }

        unset($item);
        [$selected] = (new BookingSelection())->prepare($offering,
            new Selection($offering->id(), $booking->getTransaction()->getGateway()->key(), $items, $old->getCoupon(),
                $old->usesAppointments() ? $old->getAppointmentMode() : null),
            $old->getId(), $id);
        $oldOptions = $old->getOptions();
        $newOptions = $selected->getOptions();
ksort($oldOptions);
ksort($newOptions);
        if ($oldOptions !== $newOptions || $old->getTotalSeats() !== $selected->getTotalSeats()) throw new ServiceError('option_mismatch');
        $data = ['date' => $selected->getDate(), 'time' => $selected->getTime(), 'sessions' => $selected->getAllSessions(),
            'option_sessions' => $selected->getOptionSessions(), 'resources' => $selected->getResources(),
            'appointments' => $selected->getAppointments(), 'appointment_mode' => $old->getAppointmentMode(),
            'send_notifications' => true, 'reason' => $input['reason'] ?? ''];
        $errors = $service->previewErrors($id, $data);
        $new = $service->draftFromData($booking, $data);
        if ($service->isNoopReschedule($old, $new)) throw new ServiceError('unchanged_selection');
        $optionSessions = $new->getOptionSessions();
        ksort($optionSessions);
        $allocations = [];
        foreach ($optionSessions as $optionId => $sessions)
        {
            $sessions = array_values($sessions);
            sort($sessions);
            $allocations[] = ['option_id' => (int) $optionId, 'sessions' => $sessions];
        }

        return ['valid' => !$errors, 'errors' => $errors, 'code' => $errors ? 'slot_unavailable' : '',
            'before' => $this->bookings->detail($id), 'after' => ['sessions' => $new->getAllSessions(), 'resources' => $new->getResources(),
                'option_sessions' => $allocations, 'appointments' => $new->getAppointments(), 'payment_status_unchanged' => true, 'recorded_amounts_unchanged' => true,
                'reactivates_expired_booking' => $booking->bookingStatusValue() === 'expired', 'notifications' => true],
            'dependencies' => [$this->bookings->revision($id), $data, hash('sha256', serialize(get_post_meta($offering->id()))), $new->getPricing(false, false)],
            'data' => $data];
    }
}
