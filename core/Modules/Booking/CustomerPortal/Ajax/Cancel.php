<?php

namespace DayTidy\Modules\Booking\CustomerPortal\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Booking\Booking as BookingWorkflow;
use DayTidy\Config;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\CustomerPortal\AccessService;
use DayTidy\Modules\Booking\CustomerPortal\CancellationPolicy;
use DayTidy\Modules\Booking\CustomerPortal\TokenService;

class Cancel extends AjaxHandler implements AjaxHandlerInterface
{
    private TokenService $tokens;
    private AccessService $access;
    private CancellationPolicy $policy;

    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-customer-portal-cancel',
            'guest' => true,
        ]);

        $this->tokens = new TokenService();
        $this->access = new AccessService($this->tokens);
        $this->policy = new CancellationPolicy();
    }

    public function perform(array $data): AjaxResult
    {
        $token = sanitize_text_field((string) ($data['token'] ?? ''));
        $booking_id = $this->tokens->bookingId($token);
        if (!$booking_id || !$this->access->canManage($booking_id, $token))
        {
            return AjaxResult::failure(esc_html__('Please verify the booker email before cancelling this booking.', 'daytidy'), [
                'code_required' => 1,
            ]);
        }

        if (!$this->policy->allowed($booking_id))
        {
            return AjaxResult::failure($this->policy->lastReason());
        }

        $reason = sanitize_textarea_field((string) ($data['reason'] ?? ''));
        $booking = new BookingWorkflow(Config::general());
        if (!$booking->cancel($booking_id, [
            'source' => 'customer_portal',
            'actor' => 'customer',
            'reason' => $reason,
        ]))
        {
            return AjaxResult::failure($booking->lastError() ?: esc_html__('Booking could not be cancelled.', 'daytidy'));
        }

        return AjaxResult::success(esc_html__('Your booking has been cancelled.', 'daytidy'), [
            'cancelled' => 1,
        ]);
    }

    public function validate(array $data): AjaxValidationResult
    {
        return AjaxValidationResult::valid();
    }
}
