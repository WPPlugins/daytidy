<?php
namespace DayTidy\Modules\Booking\Core\Handlers;

use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\AjaxHandler as Base;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Options\Payment;
use DayTidy\Utils;

class PaymentFormAjaxHandler extends Base implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-save-payment-form',
            'request_key' => 'daytidy',
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    /**
     * Perform the Ajax Handler
     * Security Checks are passed on this stage
     *
     * @see AjaxHandler::run()
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        // Trim
        $data = Utils::arrayTrim($data);

        // Save
        (new Payment())->merge($data);

        // Response
        return AjaxResult::success(esc_html__('Payment options saved successfully.', 'daytidy'));
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        return AjaxValidationResult::valid();
    }
}
