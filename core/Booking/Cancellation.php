<?php

namespace DayTidy\Booking;

use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\Posts\Booking as BookingPost;
use WP_Post;

class Cancellation
{
    const META_REASON = 'daytidy_cancellation_reason';
    const META_CANCELLED_AT = 'daytidy_cancelled_at';
    const META_CANCELLED_BY = 'daytidy_cancelled_by';
    const META_ACTOR = 'daytidy_cancellation_actor';
    const META_SOURCE = 'daytidy_cancellation_source';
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
     * @param mixed[] $context
     */
    public function cancel(int $booking_id, array $context = []): bool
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

        $dry_run_context = array_merge($context, ['dry_run' => true]);
        if (!$this->states->cancel($booking_id, $dry_run_context))
        {
            return $this->reject($booking_id, $this->states->lastError(), $context, $state);
        }

        if (!$this->states->cancel($booking_id, $context))
        {
            return $this->reject($booking_id, $this->states->lastError(), $context, $state);
        }

        $this->storeMetadata($booking_id, $context);
        $this->records->cancel($booking_id);

        do_action('DayTidy/A__DayTidy/Booking/Cancellation__capacity_released/after', $booking_id, $context);

        if (in_array($payment_status, [PaymentStatus::PAID, PaymentStatus::PARTIALLY_REFUNDED], true))
        {
            do_action('DayTidy/A__DayTidy/Booking/Cancellation__payment_refund/after', $booking_id, $context, $payment_status);
        }

        do_action('DayTidy/A__DayTidy/Booking/Cancellation__cancel/after', $booking_id, $context);

        $this->last_error = '';

        return true;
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
    private function storeMetadata(int $booking_id, array $context): void
    {
        update_post_meta($booking_id, self::META_REASON, wp_slash($context['reason']));
        update_post_meta($booking_id, self::META_CANCELLED_AT, $context['cancelled_at']);
        update_post_meta($booking_id, self::META_CANCELLED_BY, $context['user_id']);
        update_post_meta($booking_id, self::META_ACTOR, $context['actor']);
        update_post_meta($booking_id, self::META_SOURCE, $context['source']);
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
