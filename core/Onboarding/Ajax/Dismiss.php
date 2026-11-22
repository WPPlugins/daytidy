<?php
namespace DayTidy\Onboarding\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Onboarding\State;

class Dismiss extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-onboarding-dismiss',
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        return AjaxValidationResult::valid();
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        (new State())->dismiss();

        return AjaxResult::success(esc_html__('Offering Wizard reminder dismissed.', 'daytidy'));
    }
}
