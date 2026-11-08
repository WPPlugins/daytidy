<?php

namespace DayTidy\Modules\Booking\CustomerPortal\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\CustomerPortal\AccessService;
use DayTidy\Modules\Booking\CustomerPortal\CancellationPolicy;
use DayTidy\Modules\Booking\CustomerPortal\TokenService;
use DayTidy\Modules\Booking\CustomerPortal\VerificationService;

class SendCode extends AjaxHandler implements AjaxHandlerInterface
{
    private TokenService $tokens;
    private AccessService $access;
    private CancellationPolicy $policy;
    private VerificationService $verification;

    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-customer-portal-send-code',
            'guest' => true,
        ]);

        $this->tokens = new TokenService();
        $this->access = new AccessService($this->tokens);
        $this->policy = new CancellationPolicy();
        $this->verification = new VerificationService($this->tokens);
    }

    public function perform(array $data): AjaxResult
    {
        $token = sanitize_text_field((string) ($data['token'] ?? ''));
        $booking_id = $this->tokens->bookingId($token);
        if ($booking_id && $this->access->canView($booking_id, $token) && $this->policy->allowed($booking_id))
        {
            $this->verification->sendCode($booking_id, $token);
        }

        return AjaxResult::success(esc_html__('If this booking can be managed online, a verification code has been sent to the booker email address.', 'daytidy'));
    }

    public function validate(array $data): AjaxValidationResult
    {
        return AjaxValidationResult::valid();
    }
}
