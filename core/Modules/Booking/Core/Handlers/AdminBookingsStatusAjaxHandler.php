<?php
namespace DayTidy\Modules\Booking\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Booking\Booking as BookingService;
use DayTidy\Booking\StateService;
use DayTidy\Capabilities;
use DayTidy\Config;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\Core\Admin\BookingsCalendarEvents;
use DayTidy\Modules\Booking\Core\Admin\BookingsOperationsPage;
use DayTidy\Posts\Booking as BookingPost;

class AdminBookingsStatusAjaxHandler extends AjaxHandler implements AjaxHandlerInterface
{
    private string $last_error = '';

    public function __construct()
    {
        parent::__construct([
            'action' => BookingsOperationsPage::STATUS_ACTION,
            'request_key' => 'daytidy_admin_bookings',
            'nonce_action' => BookingsOperationsPage::NONCE_ACTION,
            'capability' => Capabilities::MANAGE_BOOKINGS,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $booking_id = absint($data['booking_id'] ?? 0);
        $dimension = sanitize_key((string) ($data['dimension'] ?? ''));
        $status = sanitize_text_field((string) ($data['status'] ?? ''));
        $booking = new BookingService(Config::general());
        $states = new StateService();
        $this->last_error = '';

        if (!$this->transition($booking_id, $dimension, $status, $booking, $states))
        {
            $message = $this->last_error ?: $booking->lastError() ?: $states->lastError();

            return AjaxResult::failure($message ?: esc_html__('Booking status could not be updated.', 'daytidy'));
        }

        return AjaxResult::success(esc_html__('Booking status updated.', 'daytidy'), BookingsCalendarEvents::statusPayload($booking_id));
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $booking_id = absint($data['booking_id'] ?? 0);
        $dimension = sanitize_key((string) ($data['dimension'] ?? ''));
        $status = isset($data['status']) && is_scalar($data['status'])
            ? sanitize_text_field((string) $data['status'])
            : '';

        if ($booking_id <= 0 || get_post_type($booking_id) !== BookingPost::PT)
        {
            return AjaxValidationResult::invalid([
                esc_html__('Booking was not found.', 'daytidy'),
            ]);
        }

        $allowed_options = $this->allowedOptions($dimension);
        if (!count($allowed_options))
        {
            return AjaxValidationResult::invalid([
                esc_html__('Booking status type is invalid.', 'daytidy'),
            ]);
        }

        if (!array_key_exists($status, $allowed_options))
        {
            return AjaxValidationResult::invalid([
                esc_html__('Booking status value is invalid.', 'daytidy'),
            ]);
        }

        return AjaxValidationResult::valid();
    }

    /**
     * @phpstan-impure
     */
    private function transition(
        int $booking_id,
        string $dimension,
        string $status,
        BookingService $booking,
        StateService $states
    ): bool
    {
        $context = ['source' => 'admin_calendar_modal'];

        if ($dimension === StateService::DIMENSION_BOOKING)
        {
            if ($status === BookingStatus::CONFIRMED) return $booking->confirm($booking_id, 'manual', $context);
            if ($status === BookingStatus::DECLINED) return $booking->decline($booking_id, $context);
            if ($status === BookingStatus::CANCELLED) return $booking->cancel($booking_id, $context);
            if ($status === BookingStatus::COMPLETED) return $booking->complete($booking_id, $context);
            if ($status === BookingStatus::FAILED) return $booking->fail($booking_id, $context);
            if ($status === BookingStatus::EXPIRED) return $booking->expire($booking_id, $context);

            return $booking->pending($booking_id, $context);
        }

        if ($dimension === StateService::DIMENSION_PAYMENT)
        {
            $status = PaymentStatus::normalize($status, '');
            if ($status === PaymentStatus::PAID) return $booking->paid($booking_id, $context);
            if ($status === PaymentStatus::PENDING) return $booking->paymentPending($booking_id, $context);
            if ($status === PaymentStatus::FAILED) return $booking->paymentFailed($booking_id, $context);
            if ($status === PaymentStatus::NOT_REQUIRED) return $booking->paymentNotRequired($booking_id, $context);
            if ($status === PaymentStatus::REFUNDED) return $this->refund($booking_id, $booking, $context);
            if ($status === PaymentStatus::PARTIALLY_REFUNDED) return $booking->partiallyRefunded($booking_id, $context);

            return $status === PaymentStatus::UNPAID && $booking->unpaid($booking_id, $context);
        }

        return false;
    }

    /**
     * @param mixed[] $context
     */
    private function refund(int $booking_id, BookingService $booking, array $context): bool
    {
        $result = $booking->refund($booking_id, array_merge($context, [
            'charge' => false,
        ]));

        if (!empty($result['success'])) return true;

        $this->last_error = (string) ($result['message'] ?? '');

        return false;
    }

    /**
     * @return array<string, string>
     */
    private function allowedOptions(string $dimension): array
    {
        if ($dimension === StateService::DIMENSION_BOOKING) return $this->normalizeOptions(BookingStatus::options());
        if ($dimension === StateService::DIMENSION_PAYMENT) return $this->normalizeOptions(PaymentStatus::editableOptions());

        return [];
    }

    /**
     * @param array<int|string, string> $options
     * @return array<string, string>
     */
    private function normalizeOptions(array $options): array
    {
        $normalized = [];

        foreach ($options as $value => $label)
        {
            $normalized[(string) $value] = (string) $label;
        }

        return $normalized;
    }
}
