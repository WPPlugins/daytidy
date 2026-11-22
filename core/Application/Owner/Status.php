<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Records;
use DayTidy\Booking\StateService;
use DayTidy\Data\PaymentStatus;

final class Status
{
    private const TRANSITIONS = ['pending' => ['confirmed', 'declined'], 'confirmed' => ['declined', 'completed']];
    /**
     * Only business context comes from typed input; identity always comes from WordPress.
     * @param array<mixed> $input
     * @return array<mixed>
     */
    public static function context(array $input, ?string $operationId = null): array
    {
        $context = ['source' => 'owner_ability', 'actor' => 'administrator', 'user_id' => get_current_user_id(),
            'reason' => sanitize_textarea_field((string) ($input['reason'] ?? '')),
            'send_notifications' => true, 'schedule_reminders' => true];
        if ($operationId !== null) $context['operation_id'] = $operationId;
        return $context;
    }

    /**
     * @param array<mixed> $context
     * @return array<mixed>
     */
    public function inspect(int $id, string $target, array $context = []): array
    {
        $state = (new StateService())->state($id);
        if (CheckoutReservation::hasCheckoutHold($id)) throw new ServiceError('payment_held');
        if (!in_array($target, self::TRANSITIONS[$state['booking']] ?? [], true)
            || ($target === 'completed' && !PaymentStatus::canCompleteBooking($state['payment']))) throw new ServiceError('invalid_state');
        if (!(bool) apply_filters('DayTidy/F__DayTidy/Booking/StateService__can_transition/allowed', true, $id,
            StateService::DIMENSION_BOOKING, $state['booking'], $target, self::context($context, $context['operation_id'] ?? null), $state))
            throw new ServiceError('invalid_state');
        return ['from' => $state['booking'], 'to' => $target, 'payment_status' => $state['payment'],
            'payment_status_unchanged' => true, 'notifications' => true];
    }
    /**
     * @param array<mixed> $context
     */
    public function write(int $id, string $target, array $context, callable $defer): void
    {
        $this->inspect($id, $target, $context);
        if (!(new StateService())->transition($id, StateService::DIMENSION_BOOKING, $target, $context, $defer)) throw new ServiceError('invalid_state');
        $method = ['confirmed' => 'confirm', 'declined' => 'decline', 'completed' => 'complete'][$target];
        if ((new Records())->$method($id) === false) throw new ServiceError('temporarily_unavailable');
        $defer(static function () use ($id, $target, $method, $context): void
        {
            if ($target === 'confirmed') do_action('DayTidy/A__DayTidy/Booking/Booking__confirm/after', $id, 'manual', $context);
            else do_action('DayTidy/A__DayTidy/Booking/Booking__' . $method . '/after', $id, $context);
        });
    }
}
