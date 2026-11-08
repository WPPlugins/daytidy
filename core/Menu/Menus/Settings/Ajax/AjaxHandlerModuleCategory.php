<?php
namespace DayTidy\Menu\Menus\Settings\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Options\LastModuleCategory;

class AjaxHandlerModuleCategory extends AjaxHandler implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-save-module-category',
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
        // Selected Category
        $category = $data['category'] ?? '';

        // Save
        (new LastModuleCategory())->set($category);

        // Response
        return AjaxResult::success(esc_html__('Module category saved successfully.', 'daytidy'), ['reload' => false]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $status = true;
        $errors = [];

        // Selected Category
        $category = $data['category'] ?? '';

        // Bad Request
        if (!is_string($category))
        {
            $status = false;
            $errors[] = esc_html__("Category should be a string.", 'daytidy');
        }

        // Validation Results
        $results = AjaxValidationResult::fromState($status, $errors);

        // Validation
        return AjaxValidationResult::from(apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModuleCategory__validate/results', $results->toArray(), $data));
    }
}
