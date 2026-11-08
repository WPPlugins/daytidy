<?php
namespace DayTidy\Menu\Menus\Settings\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Data\GeneralSettings;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Options\General as GeneralOption;

class AjaxHandlerCustomization extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-save-customization',
            'request_key' => 'daytidy',
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    /** @param mixed[] $data */
    public function perform(array $data): AjaxResult
    {
        (new GeneralOption())->merge(['primary_color' => sanitize_hex_color($data['primary_color']) ?: '']);

        return AjaxResult::success(esc_html__('Customization saved successfully. Please wait while the page refreshes.', 'daytidy'), ['reload' => true]);
    }

    /** @param mixed[] $data */
    public function validate(array $data): AjaxValidationResult
    {
        $color = $data['primary_color'] ?? null;
        $valid = is_string($color) && ($color === '' || GeneralSettings::isValidPrimaryColor($color));

        return AjaxValidationResult::fromState($valid, $valid ? [] : [
            esc_html__('Choose a dark hex color with readable contrast against white, or clear the field to use the default.', 'daytidy'),
        ]);
    }
}
