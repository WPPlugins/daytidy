<?php

namespace DayTidy\Modules\Booking\CustomerPortal\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\CustomerPortal\PageSetup;
use DayTidy\Modules\Booking\CustomerPortal\UrlService;

class CreatePage extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => PageSetup::ACTION,
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    public function perform(array $data): AjaxResult
    {
        $page_id = PageSetup::ensurePage();
        if (!$page_id)
        {
            return AjaxResult::failure(esc_html__('Customer portal page could not be created.', 'daytidy'));
        }

        return AjaxResult::success(esc_html__('Customer portal page is ready.', 'daytidy'), [
            'page_id' => $page_id,
            'title' => get_the_title($page_id),
            'permalink' => get_permalink($page_id),
            'fallback_url' => (new UrlService())->sampleFallbackTokenUrl($page_id),
        ]);
    }

    public function validate(array $data): AjaxValidationResult
    {
        return AjaxValidationResult::valid();
    }
}
