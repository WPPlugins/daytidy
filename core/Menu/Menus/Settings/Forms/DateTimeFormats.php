<?php
namespace DayTidy\Menu\Menus\Settings\Forms;

use DayTidy\Html;
use DayTidy\Data\GeneralSettings;
use DayTidy\DateRange;
use DayTidy\Forms\Fields\Wrapper;
use DayTidy\Forms\Generators\Cols24;
use DayTidy\Interfaces\FormGenerator;
use Carbon\Carbon;

class DateTimeFormats extends Base
{
    /**
     * Add Module Forms as Accordion to General Settings
     *
     * @param mixed[] $accordions
     * @param GeneralSettings $settings
     * @return mixed[]
     */
    public function accordions(array $accordions, GeneralSettings $settings): array
    {
        $accordions[] = [
            'title' => esc_html__('Date & Time Formats', 'daytidy'),
            'description' => esc_html__('Choose how dates and times appear throughout DayTidy.', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--clipboard-clock',
            'content' => $this->generate($settings, new Cols24()),
            'open' => true,
        ];

        return $accordions;
    }

    /**
     * @param GeneralSettings $settings
     * @param FormGenerator $generator
     * @return string
     */
    public function generate(GeneralSettings $settings, FormGenerator $generator): string
    {
        // Range Format
        $range_format = $settings->rangeFormat();

        // TimeZone
        $TZ = wp_timezone();

        // Start Date
        $start = Carbon::now($TZ)
            ->month(9)
            ->day(9)
            ->hour(9)
            ->minute(0)
            ->seconds(0);

        // +45 Minutes
        $_45minutes = $start->clone()->addMinutes(45);

        // +1 Hour
        $_1hour = $start->clone()->addHour();

        // +1 Day
        $_1day = $_1hour->clone()->addDay();

        // +1 Month
        $_1month = $_1hour->clone()->addMonth();

        // +2 Year
        $_2years = $_1hour->clone()->addYears(2);

        // Date Range
        $range = new DateRange($settings);

        return $generator->generate([
            new Wrapper([
                'html' => '<div class="daytidy-row daytidy-settings-format-row">
                    <div class="daytidy-col-2"><label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="daytidy_date_format">'.esc_html__('Date Format', 'daytidy').'</label></div>
                    <div class="daytidy-col-4"><input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '" type="text" name="daytidy[date_format]" id="daytidy_date_format" value="'.esc_attr($settings->dateFormat()).'" placeholder="F j, Y"></div>
                    <div class="daytidy-col-6 daytidy-text-start daytidy-center daytidy-muted daytidy-settings-format-preview">'.wp_date($settings->dateFormat()).'</div>
                </div>'
            ]),
            new Wrapper([
                'html' => '<div class="daytidy-row daytidy-settings-format-row">
                    <div class="daytidy-col-2"><label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="daytidy_time_format">'.esc_html__('Time Format', 'daytidy').'</label></div>
                    <div class="daytidy-col-4"><input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '" type="text" name="daytidy[time_format]" id="daytidy_time_format" value="'.esc_attr($settings->timeFormat()).'" placeholder="g:i a"></div>
                    <div class="daytidy-col-6 daytidy-text-start daytidy-center daytidy-muted daytidy-settings-format-preview">'.wp_date($settings->timeFormat()).'</div>
                </div>'
            ]),
            new Wrapper([
                'html' => '<h3 class="daytidy-my-0 ' . Html::get_daytidy_class('title--md', 'admin') . ' daytidy-leading-normal">'.esc_html__('Date Range Formats', 'daytidy').'</h3>'
            ]),
            new Wrapper([
                'html' => '<div class="daytidy-row daytidy-settings-format-row">
                    <div class="daytidy-col-2"><label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="daytidy_range_format_hour">'.esc_html__('Same Hour', 'daytidy').'</label></div>
                    <div class="daytidy-col-4">
                        <input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '"
                            type="text"
                            name="daytidy[range_format][hour]"
                            id="daytidy_range_format_hour"
                            value="'.esc_attr($range_format['hour']).'"
                            placeholder="F1 j1, G1:i1 - i2"
                        >
                    </div>
                    <div class="daytidy-col-6 daytidy-text-start daytidy-center daytidy-muted daytidy-settings-format-preview">'
                        .$range->generate($start, $_45minutes).
                    '</div>
                </div>
                <div class="daytidy-row daytidy-settings-format-row">
                    <div class="daytidy-col-2"><label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="daytidy_range_format_day">'.esc_html__('Same Day', 'daytidy').'</label></div>
                    <div class="daytidy-col-4">
                        <input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '"
                            type="text"
                            name="daytidy[range_format][day]"
                            id="daytidy_range_format_day"
                            value="'.esc_attr($range_format['day']).'"
                            placeholder="F1 j1, G1:i1 - G2:i2"
                        >
                    </div>
                    <div class="daytidy-col-6 daytidy-text-start daytidy-center daytidy-muted daytidy-settings-format-preview">'
                        .$range->generate($start, $_1hour).
                    '</div>
                </div>
                <div class="daytidy-row daytidy-settings-format-row">
                    <div class="daytidy-col-2"><label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="daytidy_range_format_month">'.esc_html__('Same Month', 'daytidy').'</label></div>
                    <div class="daytidy-col-4">
                        <input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '"
                            type="text"
                            name="daytidy[range_format][month]"
                            id="daytidy_range_format_month"
                            value="'.esc_attr($range_format['month']).'"
                            placeholder="F1 j1 - j2, G1:i1 - G2:i2"
                        >
                    </div>
                    <div class="daytidy-col-6 daytidy-text-start daytidy-center daytidy-muted daytidy-settings-format-preview">'
                        .$range->generate($start, $_1day).
                    '</div>
                </div>
                <div class="daytidy-row daytidy-settings-format-row">
                    <div class="daytidy-col-2"><label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="daytidy_range_format_year">'.esc_html__('Same Year', 'daytidy').'</label></div>
                    <div class="daytidy-col-4">
                        <input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '"
                            type="text"
                            name="daytidy[range_format][year]"
                            id="daytidy_range_format_year"
                            value="'.esc_attr($range_format['year']).'"
                            placeholder="F1 j1 - F2 j2, G1:i1 - G2:i2"
                        >
                    </div>
                    <div class="daytidy-col-6 daytidy-text-start daytidy-center daytidy-muted daytidy-settings-format-preview">'
                        .$range->generate($start, $_1month).
                    '</div>
                </div>
                <div class="daytidy-row daytidy-settings-format-row">
                    <div class="daytidy-col-2"><label class="' . Html::get_daytidy_class('fields-label', 'admin') . '" for="daytidy_range_format_other">'.esc_html__('Other', 'daytidy').'</label></div>
                    <div class="daytidy-col-4">
                        <input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '"
                            type="text"
                            name="daytidy[range_format][other]"
                            id="daytidy_range_format_other"
                            value="'.esc_attr($range_format['other']).'"
                            placeholder="F1 j1, Y1 G1:i1 - F2 j2, Y2 G2:i2"
                        >
                    </div>
                    <div class="daytidy-col-6 daytidy-text-start daytidy-center daytidy-muted daytidy-settings-format-preview">'
                        .$range->generate($start, $_2years).
                    '</div>
                </div>'
            ]),
        ]);
    }
}
