<?php
namespace DayTidy\Onboarding\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Onboarding\SetupService;
use Exception;

class Complete extends AjaxHandler implements AjaxHandlerInterface
{
    private SetupService $service;

    public function __construct(?SetupService $service = null)
    {
        $this->service = $service ?: new SetupService();

        parent::__construct([
            'action' => 'daytidy-onboarding-complete',
            'request_key' => 'daytidy',
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $results = $this->service->validate($data);

        if (!current_user_can(Capabilities::MANAGE_OFFERINGS))
        {
            $results->addError(esc_html__('You do not have permission to create DayTidy offerings.', 'daytidy'));
        }

        return $results;
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        try
        {
            return AjaxResult::success(
                esc_html__('Your first booking flow is ready.', 'daytidy'),
                $this->service->create($data)
            );
        }
        catch (Exception $e)
        {
            return AjaxResult::failure($e->getMessage());
        }
    }
}
