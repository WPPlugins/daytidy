<?php

namespace DayTidy\Modules\Booking\CustomerPortal\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\CustomerPortal\TokenService;
use DayTidy\Modules\Booking\CustomerPortal\VerificationService;

class VerifyCode extends AjaxHandler implements AjaxHandlerInterface
{
    private TokenService $tokens;
    private VerificationService $verification;

    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-customer-portal-verify-code',
            'guest' => true,
        ]);

        $this->tokens = new TokenService();
        $this->verification = new VerificationService($this->tokens);
    }

    public function perform(array $data): AjaxResult
    {
        $token = sanitize_text_field((string) ($data['token'] ?? ''));
        $code = sanitize_text_field((string) ($data['code'] ?? ''));
        $booking_id = $this->tokens->bookingId($token);

        if (!$booking_id || !$this->verification->verifyCode($booking_id, $token, $code))
        {
            return AjaxResult::failure(esc_html__('The verification code is invalid or expired.', 'daytidy'));
        }

        return AjaxResult::success(esc_html__('Booking management has been verified.', 'daytidy'), [
            'verified' => 1,
        ]);
    }

    public function validate(array $data): AjaxValidationResult
    {
        return AjaxValidationResult::valid();
    }
}
