<?php
namespace DayTidy\Menu\Menus\Settings\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Application\Configuration\Customization;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;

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
        try
        {
            (new WriteLock())->run(function () use ($data): void
            {
                $customization = new Customization();
                $customization->write($customization->inspect($this->values($data)));
            });
        }
        catch (ServiceError $error)
        {
            return AjaxResult::failure(esc_html__('DayTidy could not save your customization. Reload and try again.', 'daytidy'));
        }

        return AjaxResult::success(esc_html__('Customization saved successfully. Please wait while the page refreshes.', 'daytidy'), ['reload' => true]);
    }

    /** @param mixed[] $data */
    public function validate(array $data): AjaxValidationResult
    {
        try
        {
            (new Customization())->normalize($this->values($data));
            $valid = true;
        }
        catch (ServiceError $error) { $valid = false; }

        return AjaxValidationResult::fromState($valid, $valid ? [] : [
            esc_html__('Choose a valid hex color, or clear the field to use the default.', 'daytidy'),
        ]);
    }
    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private function values(array $data): array
    {
        return array_map(static fn($value) => $value === '' ? null : $value,
            array_intersect_key($data, Customization::inputSchema()['properties']));
    }
}
