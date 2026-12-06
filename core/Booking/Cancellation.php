<?php

namespace DayTidy\Booking;

use Closure;
use DayTidy\Application\ServiceError;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\Db;
use DayTidy\Posts\Booking as BookingPost;
use WP_Post;

class Cancellation
{
    const META_REASON = 'daytidy_cancellation_reason';
    const META_CANCELLED_AT = 'daytidy_cancelled_at';
    const META_CANCELLED_BY = 'daytidy_cancelled_by';
    const META_ACTOR = 'daytidy_cancellation_actor';
    const META_SOURCE = 'daytidy_cancellation_source';
    const META_OPERATION = 'daytidy_cancellation_operation';
    const CONTEXT_RECORDS_SYNC_OWNER = '_daytidy_records_sync_owner';
    const RECORDS_SYNC_OWNER = 'cancellation_workflow';

    private StateService $states;
    private Records $records;
    private string $last_error = '';
    /**
     * @var array<string, mixed>
     */
    private array $last_context = [];

    public function __construct(?StateService $states = null, ?Records $records = null)
    {
        $this->states = $states ?: new StateService();
        $this->records = $records ?: new Records();
    }

    public function lastError(): string
    {
        return $this->last_error;
    }

    /**
     * @return array<string, mixed>
     */
    public function lastContext(): array
    {
        return $this->last_context;
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function withBookingLock(Db $db, int $booking_id, callable $work)
    {
        if ($booking_id < 1) return $work();
        $key = hash('sha256', $db->wpdb()->posts . ':booking-cancellation:' . $booking_id);
        if ((int) $db->getVar($db->prepare('SELECT GET_LOCK(%s, 5)', $key)) !== 1)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        try
        {
            wp_cache_delete($booking_id, 'posts');
            wp_cache_delete($booking_id, 'post_meta');
            return $work();
        }
        finally { $db->getVar($db->prepare('SELECT RELEASE_LOCK(%s)', $key)); }
    }

    /**
     * @param mixed[] $context
     * @param (callable(Closure): void)|null $defer
     */
    public function cancel(int $booking_id, array $context = [], ?callable $defer = null): bool
    {
        $booking_id = absint($booking_id);
        $post = $this->bookingPost($booking_id);
        if (!$post) return false;

        $context = $this->context($context);
        $this->last_context = $context;
        $state = $this->states->state($booking_id);
        $payment_status = $state[StateService::DIMENSION_PAYMENT];

        if (!$this->canCancel($booking_id, $state, $context)) return false;

        do_action('DayTidy/A__DayTidy/Booking/Cancellation__cancel/before', $booking_id, $context, $state);

        $context[self::CONTEXT_RECORDS_SYNC_OWNER] = self::RECORDS_SYNC_OWNER;
        $this->last_context = $context;

        if ($defer === null && !$this->states->cancel($booking_id, array_merge($context, ['dry_run' => true])))
        {
            return $this->reject($booking_id, $this->states->lastError(), $context, $state);
        }

        $changed = $defer === null ? $this->states->cancel($booking_id, $context)
            : $this->states->transition($booking_id, StateService::DIMENSION_BOOKING, BookingStatus::CANCELLED, $context, $defer);
        if (!$changed)
        {
            return $this->reject($booking_id, $this->states->lastError(), $context, $state);
        }

        $this->storeMetadata($booking_id, $context, $defer !== null);
        if ($this->records->cancel($booking_id) === false && $defer !== null)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        $after = static function () use ($booking_id, $context, $payment_status): void
        {
            do_action('DayTidy/A__DayTidy/Booking/Cancellation__capacity_released/after', $booking_id, $context);
            if (!DepositPayments::terms($booking_id) && !in_array($context['source'], ['agent', 'owner_ability'], true)
                && in_array($payment_status, [PaymentStatus::PAID, PaymentStatus::PARTIALLY_REFUNDED], true))
                do_action('DayTidy/A__DayTidy/Booking/Cancellation__payment_refund/after', $booking_id, $context, $payment_status);
            do_action('DayTidy/A__DayTidy/Booking/Cancellation__cancel/after', $booking_id, $context);
        };
        if ($defer) $defer($after);
        else $after();

        $this->last_error = '';

        return true;
    }

    /**
     * Canonical administrator eligibility, without recording errors or firing write hooks.
     * @param array<mixed> $context
     */
    public function eligibility(int $booking_id, array $context = []): string
    {
        $post = get_post($booking_id);
        if (!$post || $post->post_type !== BookingPost::PT) return 'booking_not_found';
        $state = $this->states->state($booking_id);
        if (in_array($state[StateService::DIMENSION_BOOKING], BookingStatus::terminal(), true)) return 'invalid_state';
        if (CheckoutReservation::hasCheckoutHold($booking_id)) return 'payment_held';
        if (!(bool) apply_filters('DayTidy/F__DayTidy/Booking/Cancellation__can_cancel/allowed',
            true, $booking_id, $state, $this->context($context))) return 'cancellation_not_allowed';
        return '';
    }

    private function bookingPost(int $booking_id): ?WP_Post
    {
        $post = $booking_id ? get_post($booking_id) : null;

        if (!$post instanceof WP_Post || $post->post_type !== BookingPost::PT)
        {
            $this->last_error = esc_html__('Booking was not found.', 'daytidy');
            return null;
        }

        return $post;
    }

    /**
     * @param mixed[] $context
     * @return array<string, mixed>
     */
    private function context(array $context): array
    {
        $context['source'] = sanitize_key((string) ($context['source'] ?? 'manual'));
        $context['actor'] = sanitize_key((string) ($context['actor'] ?? $context['source']));
        $context['user_id'] = isset($context['user_id']) ? absint($context['user_id']) : get_current_user_id();
        $context['cancelled_at'] = current_time('Y-m-d H:i:s', true);
        $context['reason'] = sanitize_textarea_field((string) ($context['reason'] ?? ''));

        return $context;
    }

    /**
     * @param array{booking: string, payment: string} $state
     * @param mixed[] $context
     */
    private function canCancel(int $booking_id, array $state, array $context): bool
    {
        if ($state[StateService::DIMENSION_BOOKING] === BookingStatus::CANCELLED)
        {
            return $this->reject(
                $booking_id,
                esc_html__('Booking is already cancelled.', 'daytidy'),
                $context,
                $state
            );
        }

        if (in_array($state[StateService::DIMENSION_BOOKING], BookingStatus::terminal(), true))
        {
            return $this->reject(
                $booking_id,
                esc_html__('Booking cannot be cancelled from its current booking status.', 'daytidy'),
                $context,
                $state
            );
        }

        $allowed = (bool) apply_filters(
            'DayTidy/F__DayTidy/Booking/Cancellation__can_cancel/allowed',
            true,
            $booking_id,
            $state,
            $context
        );

        if (!$allowed)
        {
            return $this->reject(
                $booking_id,
                esc_html__('Booking cancellation is not allowed.', 'daytidy'),
                $context,
                $state
            );
        }

        return true;
    }

    /**
     * @param mixed[] $context
     */
    private function storeMetadata(int $booking_id, array $context, bool $strict): void
    {
        $values = [self::META_REASON => $context['reason'], self::META_CANCELLED_AT => $context['cancelled_at'],
            self::META_CANCELLED_BY => $context['user_id'], self::META_ACTOR => $context['actor'],
            self::META_SOURCE => $context['source']];
        if ($strict) $values[self::META_OPERATION] = $context['operation_id'];
        foreach ($values as $key => $value)
        {
            if (!update_post_meta($booking_id, $key, wp_slash($value)) && $strict
                && (!metadata_exists('post', $booking_id, $key) || get_post_meta($booking_id, $key, true) !== (string) $value))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }
    }

    /**
     * @param mixed[] $context
     * @param array{booking: string, payment: string} $state
     */
    private function reject(int $booking_id, string $message, array $context, array $state): bool
    {
        $this->last_error = $message;
        update_post_meta($booking_id, StateService::META_LAST_ERROR, $message);

        do_action(
            'DayTidy/A__DayTidy/Booking/Cancellation__cancel/rejected',
            $booking_id,
            $message,
            $context,
            $state
        );

        return false;
    }
}
