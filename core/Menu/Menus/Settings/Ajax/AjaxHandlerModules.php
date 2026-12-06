<?php
namespace DayTidy\Menu\Menus\Settings\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;
use DayTidy\Capabilities;
use DayTidy\Input;
use Webilia\WP\Helpers\Arr;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Options\Modules as ModulesOption;

class AjaxHandlerModules extends AjaxHandler implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-save-modules',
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
        try { return (new WriteLock())->run(fn(): AjaxResult => $this->save($data)); }
        catch (ServiceError $error)
        {
            return AjaxResult::failure(esc_html__('DayTidy settings are being updated. Reload and try again.', 'daytidy'));
        }
    }

    /** @param mixed[] $data */
    private function save(array $data): AjaxResult
    {
        // Filter modules before save
        // Useful to disable sub-modules
        $data = apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModules__perform/data', $data);

        $data = Input::sanitize($data);

        // Save
        (new ModulesOption())->merge($data);

        // Response
        return AjaxResult::success(esc_html__('Modules saved successfully. Please wait while the page refreshes.', 'daytidy'), ['reload' => true]);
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
            $errors[] = esc_html__("Modules should be sent as an array.", 'daytidy');
        }

        // Validation Results
        $results = AjaxValidationResult::fromState($status, $errors);

        // Validation By Modules and Third Parties
        return AjaxValidationResult::from(apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModules__validate/results', $results, $data));
    }
}
