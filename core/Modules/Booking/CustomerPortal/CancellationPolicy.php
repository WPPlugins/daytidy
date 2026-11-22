<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Booking\StateService;
use DayTidy\Data\BookingStatus;
use DayTidy\Entities\Booking as BookingEntity;

class CancellationPolicy
{
    private string $last_reason = '';
    private string $last_reason_code = '';

    public function lastReason(): string
    {
        return $this->last_reason;
    }

    public function lastReasonCode(): string
    {
        return $this->last_reason_code;
    }

    public function allowed(int $booking_id): bool
    {
        $this->last_reason = '';
        $this->last_reason_code = '';
        $booking_id = absint($booking_id);
        if (!$booking_id)
        {
            $this->last_reason = esc_html__('Booking was not found.', 'daytidy');
            return false;
        }

        if (!PortalSettings::cancellationEnabled())
        {
            $this->last_reason_code = 'disabled';
            $this->last_reason = esc_html__('Online cancellation is not enabled for this booking.', 'daytidy');
            return false;
        }

        $states = new StateService();
        $state = $states->state($booking_id);
        if (in_array($state[StateService::DIMENSION_BOOKING], BookingStatus::terminal(), true))
        {
            $this->last_reason_code = 'terminal';
            $this->last_reason = esc_html__('This booking cannot be cancelled from its current status.', 'daytidy');
            return false;
        }

        $starts_at = $this->firstSessionTimestamp($booking_id);
        if ($this->hasStarted($starts_at))
        {
            $this->last_reason_code = 'started';
            $this->last_reason = esc_html__('This booking has already started and can no longer be cancelled online.', 'daytidy');
            return false;
        }

        if (!$this->outsideCutoff($starts_at))
        {
            $this->last_reason_code = 'cutoff';
            $this->last_reason = esc_html__('This booking is too close to its start time to cancel online.', 'daytidy');
            return false;
        }

        $context = [
            'source' => 'customer_portal',
            'actor' => 'customer',
        ];

        $allowed = (bool) apply_filters(
            'DayTidy/F__DayTidy/Booking/Cancellation__can_cancel/allowed',
            true,
            $booking_id,
            $state,
            $context
        );

        $allowed = (bool) apply_filters(
            'DayTidy/F__DayTidy/Modules/Booking/CustomerPortal/CancellationPolicy__allowed/allowed',
            $allowed,
            $booking_id,
            $state,
            $context
        );

        if (!$allowed)
        {
            $this->last_reason_code = 'policy_denied';
            $this->last_reason = esc_html__('This booking cannot be cancelled online.', 'daytidy');
        }

        return $allowed;
    }

    private function hasStarted(int $starts_at): bool
    {
        return $starts_at > 0 && $starts_at <= current_time('timestamp', true);
    }

    private function outsideCutoff(int $starts_at): bool
    {
        $cutoff = PortalSettings::cancellationCutoffHours() * HOUR_IN_SECONDS;
        if ($cutoff <= 0) return true;

        if (!$starts_at) return true;

        return $starts_at > (current_time('timestamp', true) + $cutoff);
    }

    private function firstSessionTimestamp(int $booking_id): int
    {
        $session = (string) get_post_meta($booking_id, 'daytidy_session', true);
        if ($session)
        {
            $timestamp = strtotime($session);

            return $timestamp ? (int) $timestamp : 0;
        }

        try
        {
            $booking = new BookingEntity($booking_id);
            $session = $booking->getData()->getFirstSession();
        }
        catch (\Throwable $e)
        {
            $session = '';
        }

        if (!$session) $session = (string) get_post_field('post_date_gmt', $booking_id);

        $timestamp = strtotime((string) $session);

        return $timestamp ? (int) $timestamp : 0;
    }
}
