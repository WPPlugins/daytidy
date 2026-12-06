<?php
namespace DayTidy\Modules\Offering\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Capabilities;
use DayTidy\Forms\CustomFields;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Options\General;

class AjaxHandlerOfferingData extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-save-offering-data',
            'request_key' => 'daytidy',
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    /** @param mixed[] $data */
    public function validate(array $data): AjaxValidationResult
    {
        if (!array_key_exists('fields', $data) || (!is_array($data['fields']) && $data['fields'] !== ''))
            return AjaxValidationResult::fromState(false, [esc_html__('Invalid field configuration.', 'daytidy')]);

        $errors = CustomFields::configurationErrors((array) $data['fields'], false, esc_html__('Offering Data', 'daytidy'));
        return AjaxValidationResult::fromState(!$errors, $errors);
    }

    /** @param mixed[] $data */
    public function perform(array $data): AjaxResult
    {
        (new WriteLock())->run(static function () use ($data): void
        {
            $option = new General();
            $settings = $option->get();
            $module = $settings['modules']['offering/core'] ?? [];
            if (!is_array($module)) $module = [];
            $module['fields'] = CustomFields::normalize((array) ($data['fields'] ?? []));
            $option->merge(['modules' => ['offering/core' => $module]]);
        });

        return AjaxResult::success(esc_html__('Configuration saved successfully.', 'daytidy'), ['reload' => false]);
    }
}
