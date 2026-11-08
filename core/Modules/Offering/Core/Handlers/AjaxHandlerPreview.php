<?php
namespace DayTidy\Modules\Offering\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Html;
use DayTidy\Recurrence\Factory;
use Carbon\Carbon;
use Webilia\WP\Formats\Date as DateFormat;
use Webilia\WP\Formats\DateTime;
use Webilia\WP\Helpers\Arr;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;

class AjaxHandlerPreview extends AjaxHandler implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-recurrence-preview',
            'nonce_name' => '_daytidy_nonce',
            'nonce_action' => 'daytidy-offering',
            'request_key' => 'daytidy',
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
        // Recurrence
        $recurrence = Factory::recurrence($data);

        $HTML = '';
        if ($recurrence)
        {
            $humanified = ucfirst(
                $recurrence->humanReadable([
                    'date_formatter' => fn($date) => Carbon::parse($date)->format(DateFormat::wp())
                ])
            );
            $count = $recurrence->count();

            $sessions = '';
            foreach ($recurrence->getSessions(20) as $occ)
            {
                $sessions .= '<li>'.$occ->format(DateTime::wp()).'</li>';
            }

            $HTML = '<div class="daytidy-row daytidy-recurrence-preview">
                <div class="daytidy-col-12">
                    <h4 class="daytidy-no-border '.Html::get_daytidy_class('title--sm', 'admin').'">'.esc_html($humanified).'</h4>
                    <p class="daytidy-subtitle '.Html::get_daytidy_class('description--sm', 'admin').'"><strong class="daytidy-offering-preview-subtitle">'.sprintf(
                            // translators: %s: Recurrence count.
                            esc_html__('Count: %s', 'daytidy'),
                            number_format_i18n($count)
                        ).'</strong></p>
                    <ul>'.$sessions.'</ul>
                </div>
            </div>';
        }

        // Response
        $result = AjaxResult::success($HTML, ['reload' => false]);

        return AjaxResult::from(apply_filters('DayTidy/F__DayTidy/Modules/Offering/Core/Handlers/AjaxHandlerPreview__perform/results', $result, $data));
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $status = true;
        $errors = [];

        if (!Capabilities::canCreateOffering())
        {
            $status = false;
            $errors[] = esc_html__("You're not authorized to create or edit offerings.", 'daytidy');
        }

        // Bad Request
        if (Arr::not($data))
        {
            $status = false;
            $errors[] = esc_html__('Recurring rules should be sent as an array.', 'daytidy');
        }

        // Missed Data
        if (Arr::falsy($data, 'freq') or Arr::falsy($data, 'schedule_start') or Arr::falsy($data, 'finish_method'))
        {
            $status = false;
            $errors[] = esc_html__('Some required data is missing.', 'daytidy');
        }

        // Validation Results
        $results = AjaxValidationResult::fromState($status, $errors);

        // Validation By Modules and Third Parties
        return AjaxValidationResult::from(apply_filters('DayTidy/F__DayTidy/Modules/Offering/Core/Handlers/AjaxHandlerPreview__validate/results', $results->toArray(), $data));
    }
}
