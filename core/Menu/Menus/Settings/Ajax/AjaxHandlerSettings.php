<?php
namespace DayTidy\Menu\Menus\Settings\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use Webilia\WP\Helpers\Arr;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Options\General as GeneralOption;

class AjaxHandlerSettings extends AjaxHandler implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-save-settings',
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
        // Allow modules and third parties to normalize submitted settings.
        $data = apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerSettings__perform/data', $data);

        // Save
        (new GeneralOption())->merge($data);

        // Response
        return AjaxResult::success(esc_html__('Configuration saved successfully.', 'daytidy'), ['reload' => false]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $status = true;
        $errors = [];

        // Bad Request
        if (Arr::not($data))
        {
            $status = false;
            $errors[] = esc_html__("Configurations should be sent as an array.", 'daytidy');
        }

        // Validation Results
        $results = AjaxValidationResult::fromState($status, $errors);

        // Validation By Modules and Third Parties
        return AjaxValidationResult::from(apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerSettings__validate/results', $results->toArray(), $data));
    }
}
