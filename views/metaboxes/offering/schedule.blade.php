<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-offering-schedule" data-offering-id="{{ $post_id }}">

    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Schedule', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Set when this offering takes place and manage its sessions.', 'daytidy') }}</p>
    </div>

    <div class="daytidy-schedule-repeat-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
        <div class="daytidy-col-2">{!! \DayTidy\Forms\Tags\Label::required([
            'for' => 'daytidy_freq',
            'title' => esc_html__('Repeat Type', 'daytidy'),
            'class' => \DayTidy\Html::get_daytidy_class('fields-label'),
        ]) !!}
        </div>
        <div class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">{!! \DayTidy\Forms\Fields\RepeatTypes::html([
            'name' => 'daytidy[freq]',
            'id' => 'daytidy_freq',
            'value' => $data['daytidy_freq'] ?? \DayTidy\Data\RepeatTypes::CUSTOM,
            'required' => true,
        ]) !!}
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-schedule-repeat-description-custom">{{ esc_html__('Manage custom sessions individually.', 'daytidy') }}</p>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-schedule-repeat-description-weekly">{{ esc_html__('Repeat on selected weekdays.', 'daytidy') }}</p>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-schedule-repeat-description-recurring">{{ esc_html__('Choose how often sessions repeat.', 'daytidy') }}</p>
        </div>
    </div>

    <div class="daytidy-recurrence-container">

        <div class="daytidy-recurrence-section daytidy-recurrence-section-sessions {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::CUSTOM]) }}">
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_recurrence_custom_session">{{ esc_html__('Sessions', 'daytidy') }}</label>
            <div class="daytidy-row daytidy-recurrence-session-controls">
                <div class="daytidy-col-12 daytidy-col-inline">
                    {!! \DayTidy\Forms\Fields\DateTimeRange::html([
                        'id' => 'daytidy_recurrence_custom_session',
                        'attributes' => [
                            'title' => esc_html__('Start and End Date and time', 'daytidy'),
                        ],
                        'value' => $metabox->period(),
                        'class' => 'daytidy-d-inline-block daytidy-min-width-300'
                    ]) !!}
                    {!! \DayTidy\Forms\Tags\Button::html([
                        'id' => 'daytidy_recurrence_custom_add_button',
                        'label' => esc_html__('Add', 'daytidy'),
                        'class' => 'wui-button daytidy-button daytidy-primary-button'
                    ]) !!}
                </div>
            </div>
            <div class="daytidy-row">
                <div class="daytidy-col-12 daytidy-list daytidy-editable-collection daytidy-recurrence-session-list {{ \Webilia\WP\Helpers\Arr::isset_and_array($data, 'daytidy_sessions') && count($data['daytidy_sessions']) ? '' : 'daytidy-recurrence-session-list-empty' }} {{ \DayTidy\Html::get_daytidy_class(['list', 'editable-collection']) }}" id="daytidy_recurrence_custom_session_wrapper">
                    @if (\Webilia\WP\Helpers\Arr::isset_and_array($data, 'daytidy_sessions'))
                        @foreach ($data['daytidy_sessions'] as $session)
                            @php($session_string = $metabox->toString($session, $post_id))
                            <span class="daytidy-list-row daytidy-recurrence-custom-session {{ \DayTidy\Html::get_daytidy_class('list-row') }}" data-session="{{ $session_string }}">
                                <span class="daytidy-list-row-primary {{ \DayTidy\Html::get_daytidy_class('list-row-primary') }}">{{ $session_string }}</span>
                                <input type="hidden" name="daytidy[sessions][]" value="{!! esc_attr($session_string) !!}">
                                <button type="button" class="wui-button--tertiary daytidy-button--tertiary wui-button daytidy-button wui-button--icon daytidy-button--icon daytidy-recurrence-custom-session-remove" aria-label="{{ esc_attr__('Remove', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span></button>
                            </span>
                        @endforeach
                    @endif
                    {!! \DayTidy\EmptyState::info(esc_html__('No sessions added yet.', 'daytidy'), ['class' => 'daytidy-recurrence-session-list-empty-message']) !!}
                </div>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-start-duration-interval {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::WEEKLY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_schedule_start"><span class="daytidy-schedule-start-label-default">{{ esc_html__('Start and Duration', 'daytidy') }}</span><span class="daytidy-schedule-start-label-recurring">{{ esc_html__('Start', 'daytidy') }}</span> <span class="daytidy-required">*</span></label>
                    {!! \DayTidy\Forms\Fields\DateTime::html([
                        'name' => 'daytidy[schedule_start]',
                        'id' => 'daytidy_schedule_start',
                        'attributes' => [
                            'title' => esc_html__('Start Date and time', 'daytidy'),
                        ],
                        'value' => \Webilia\WP\Helpers\Arr::isset($data, 'daytidy_schedule_start') ? $metabox->toFormat($data['daytidy_schedule_start']) : $metabox->start(),
                        'class' => 'daytidy-d-inline-block daytidy-min-width-200'
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Please select a date and time as the starting point for finding sessions.', 'daytidy') }}</p>
                </div>
                <div class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_interval">{{ esc_html__('Repeat Interval', 'daytidy') }}</label>
                    {!! \DayTidy\Forms\Fields\NumberSpinner::html([
                        'name' => 'daytidy[interval]',
                        'id' => 'daytidy_interval',
                        'attributes' => [
                            'title' => esc_html__('Repeat Interval', 'daytidy'),
                        ],
                        'value' => \Webilia\WP\Helpers\Arr::ternary($data, 'daytidy_interval', 1),
                        'min' => 1,
                        'step' => 1,
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-schedule-interval-description-weekly">{{ esc_html__('Every matching week.', 'daytidy') }}</p>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-schedule-interval-description-minutely">{{ esc_html__('If you enter 2 as the interval value, the offering occurs every two matching units (days, weeks).', 'daytidy') }}</p>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-schedule-interval-description-other">{{ esc_html__('Every matching interval.', 'daytidy') }}</p>
                </div>
                <fieldset class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <legend class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-schedule-duration-heading">{{ esc_html__('Duration', 'daytidy') }}</legend>
                    <div class="daytidy-duration-picker {{ \DayTidy\Html::get_daytidy_class('duration-picker') }}">
                        <div class="daytidy-duration-picker-section {{ \DayTidy\Html::get_daytidy_class(['fields-gap', 'duration-picker-section']) }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_schedule_duration_days">{{ esc_html__('Days', 'daytidy') }}</label>
                            {!! \DayTidy\Forms\Fields\NumberSpinner::html([
                                'name' => 'daytidy[schedule_duration][days]',
                                'id' => 'daytidy_schedule_duration_days',
                                'vertical' => true,
                                'attributes' => [
                                    'title' => esc_html__('Days', 'daytidy'),
                                ],
                                'value' => \Webilia\WP\Helpers\Arr::ternary($duration, 'days', 0),
                                'min' => 0,
                                'step' => 1,
                                'max' => 365,
                            ]) !!}
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} screen-reader-text">{{ esc_html__('0–365', 'daytidy') }}</p>
                        </div>
                        <div class="daytidy-duration-picker-section {{ \DayTidy\Html::get_daytidy_class(['fields-gap', 'duration-picker-section']) }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_schedule_duration_hours">{{ esc_html__('Hours', 'daytidy') }}</label>
                            {!! \DayTidy\Forms\Fields\NumberSpinner::html([
                                'name' => 'daytidy[schedule_duration][hours]',
                                'id' => 'daytidy_schedule_duration_hours',
                                'vertical' => true,
                                'attributes' => [
                                    'title' => esc_html__('Hours', 'daytidy'),
                                ],
                                'value' => \Webilia\WP\Helpers\Arr::ternary($duration, 'hours', 2),
                                'min' => 0,
                                'step' => 1,
                                'max' => 23,
                            ]) !!}
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} screen-reader-text">{{ esc_html__('0–23', 'daytidy') }}</p>
                        </div>
                        <div class="daytidy-duration-picker-section {{ \DayTidy\Html::get_daytidy_class(['fields-gap', 'duration-picker-section']) }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_schedule_duration_minutes">{{ esc_html__('Minutes', 'daytidy') }}</label>
                            {!! \DayTidy\Forms\Fields\NumberSpinner::html([
                                'name' => 'daytidy[schedule_duration][minutes]',
                                'id' => 'daytidy_schedule_duration_minutes',
                                'vertical' => true,
                                'attributes' => [
                                    'title' => esc_html__('Minutes', 'daytidy'),
                                ],
                                'value' => \Webilia\WP\Helpers\Arr::ternary($duration, 'minutes', 0),
                                'min' => 0,
                                'step' => 1,
                                'max' => 59,
                            ]) !!}
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} screen-reader-text">{{ esc_html__('0–59', 'daytidy') }}</p>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-count-until {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::WEEKLY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_finish_method">{{ esc_html__('Finish Method', 'daytidy') }} <span class="daytidy-required">*</span></label>
                    {!! \DayTidy\Forms\Fields\Dropdown::html([
                        'id' => 'daytidy_finish_method',
                        'name' => 'daytidy[finish_method]',
                        'attributes' => [
                            'title' => esc_html__('Finish Method', 'daytidy'),
                        ],
                        'value' => $finish_method,
                        'options' => [
                            'count' => esc_html__('After n repeats', 'daytidy'),
                            'until' => esc_html__('On following date', 'daytidy'),
                        ]
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Choose a count or an ending date.', 'daytidy') }}</p>
                </div>
                <div class="daytidy-col-6">
                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $finish_method === 'until' ? 'daytidy-is-hidden' : '' }}" id="daytidy_recurrence_count">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_recurrence_count_input">{{ esc_html__('Count', 'daytidy') }} <span class="daytidy-required">*</span></label>
                        {!! \DayTidy\Forms\Fields\NumberSpinner::html([
                            'name' => 'daytidy[count]',
                            'id' => 'daytidy_recurrence_count_input',
                            'attributes' => [
                                'title' => esc_html__('Repeat Count', 'daytidy'),
                            ],
                            'value' => \Webilia\WP\Helpers\Arr::ternary($data, 'daytidy_count', 20),
                            'min' => 1,
                            'step' => 1,
                            'max' => 100,
                        ]) !!}
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('1–100 sessions', 'daytidy') }}</p>
                    </div>
                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $finish_method === 'count' ? 'daytidy-is-hidden' : '' }}" id="daytidy_recurrence_until">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy_recurrence_until_input">{{ esc_html__('Until', 'daytidy') }} <span class="daytidy-required">*</span></label>
                        {!! \DayTidy\Forms\Fields\DateTime::html([
                            'name' => 'daytidy[schedule_until]',
                            'id' => 'daytidy_recurrence_until_input',
                            'attributes' => [
                                'title' => esc_html__('Repeat Until', 'daytidy'),
                            ],
                            'value' => \Webilia\WP\Helpers\Arr::isset($data, 'daytidy_schedule_until') ? $metabox->toFormat($data['daytidy_schedule_until']) : $metabox->until(),
                        ]) !!}
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Choose an ending date.', 'daytidy') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <hr class="{{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::WEEKLY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">

        <div class="{{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY]) }}">
            <label>
                <input type="checkbox" name="daytidy[rolling]" value="1" {!! checked(!empty($data['daytidy_intraday_schedule']['schedule']['rolling']), true, false) !!}>
                {{ esc_html__('Keep generating appointment starts for the next 90 days', 'daytidy') }}
            </label>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Uses a rolling window instead of the finish method above.', 'daytidy') }}</p>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-minutes {{ \DayTidy\Html::get_daytidy_class('accordion') }} {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-12">
                    <button type="button" class="daytidy-toggle-bar {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'toggle-bar']) }} daytidy-focus-ring" data-toggle="#daytidy_recurrence_minutes_checkboxes" aria-controls="daytidy_recurrence_minutes_checkboxes" aria-expanded="{{ count($minutes) ? 'true' : 'false' }}">
                        <span class="daytidy-recurrence-section-label">{{ esc_html__('Minutes', 'daytidy') }}</span>
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--up-arrow-s {{ count($minutes) ? '' : 'daytidy-is-hidden' }}"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s {{ count($minutes) ? 'daytidy-is-hidden' : '' }}"></span></span>
                        </span>
                    </button>
                    <div class="daytidy-recurrence-items {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ count($minutes) ? '' : 'daytidy-is-hidden' }}" id="daytidy_recurrence_minutes_checkboxes">
                        {!! \DayTidy\Forms\Fields\Checkboxes::html([
                            'name' => 'daytidy[minutes][]',
                            'value' => $minutes,
                            'options' => \DayTidy\Data\Time::minutes(),
                            'class' => \DayTidy\Html::get_daytidy_class(['checkbox-switcher', 'checkbox-switcher-compact']),
                        ]) !!}
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Leave all items unselected to include all of them.', 'daytidy') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-hours {{ \DayTidy\Html::get_daytidy_class('accordion') }} {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-12">
                    <button type="button" class="daytidy-toggle-bar {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'toggle-bar']) }} daytidy-focus-ring" data-toggle="#daytidy_recurrence_hours_checkboxes" aria-controls="daytidy_recurrence_hours_checkboxes" aria-expanded="{{ count($hours) ? 'true' : 'false' }}">
                        <span class="daytidy-recurrence-section-label">{{ esc_html__('Hours', 'daytidy') }}</span>
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--up-arrow-s {{ count($hours) ? '' : 'daytidy-is-hidden' }}"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s {{ count($hours) ? 'daytidy-is-hidden' : '' }}"></span></span>
                        </span>
                    </button>
                    <div class="daytidy-recurrence-items {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ count($hours) ? '' : 'daytidy-is-hidden' }}" id="daytidy_recurrence_hours_checkboxes">
                        {!! \DayTidy\Forms\Fields\Checkboxes::html([
                            'name' => 'daytidy[hours][]',
                            'value' => $hours,
                            'options' => \DayTidy\Data\Time::hours(),
                            'class' => \DayTidy\Html::get_daytidy_class(['checkbox-switcher', 'checkbox-switcher-compact']),
                        ]) !!}
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Leave all items unselected to include all of them.', 'daytidy') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-monthdays {{ \DayTidy\Html::get_daytidy_class('accordion') }} {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-12">
                    <button type="button" class="daytidy-toggle-bar {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'toggle-bar']) }} daytidy-focus-ring" data-toggle="#daytidy_recurrence_monthdays_checkboxes" aria-controls="daytidy_recurrence_monthdays_checkboxes" aria-expanded="{{ count($monthdays) ? 'true' : 'false' }}">
                        <span class="daytidy-recurrence-section-label">{{ esc_html__('Month Days', 'daytidy') }}</span>
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--up-arrow-s {{ count($monthdays) ? '' : 'daytidy-is-hidden' }}"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s {{ count($monthdays) ? 'daytidy-is-hidden' : '' }}"></span></span>
                        </span>
                    </button>
                    <div class="daytidy-recurrence-items {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ count($monthdays) ? '' : 'daytidy-is-hidden' }}" id="daytidy_recurrence_monthdays_checkboxes">
                        {!! \DayTidy\Forms\Fields\Checkboxes::html([
                            'name' => 'daytidy[monthdays][]',
                            'value' => \Webilia\WP\Helpers\Arr::ternary($data, 'daytidy_monthdays', []),
                            'options' => \DayTidy\Data\Months::days(),
                            'class' => \DayTidy\Html::get_daytidy_class(['checkbox-switcher', 'checkbox-switcher-compact']),
                        ]) !!}
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Leave all items unselected to include all of them.', 'daytidy') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-days {{ \DayTidy\Html::get_daytidy_class('accordion') }} {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::WEEKLY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-12">
                    <button type="button" class="daytidy-toggle-bar {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'toggle-bar']) }} daytidy-focus-ring" data-toggle="#daytidy_recurrence_weekdays_checkboxes" aria-controls="daytidy_recurrence_weekdays_checkboxes" aria-expanded="{{ count($days) ? 'true' : 'false' }}">
                        <span class="daytidy-recurrence-section-label">{{ esc_html__('Week Days', 'daytidy') }}</span>
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--up-arrow-s {{ count($days) ? '' : 'daytidy-is-hidden' }}"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s {{ count($days) ? 'daytidy-is-hidden' : '' }}"></span></span>
                        </span>
                    </button>
                    <div class="daytidy-recurrence-items {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ count($days) ? '' : 'daytidy-is-hidden' }}" id="daytidy_recurrence_weekdays_checkboxes">
                        {!! \DayTidy\Forms\Fields\Checkboxes::html([
                            'name' => 'daytidy[days][]',
                            'value' => \Webilia\WP\Helpers\Arr::ternary($data, 'daytidy_days', []),
                            'options' => \DayTidy\Data\Weekdays::get(),
                            'class' => \DayTidy\Html::get_daytidy_class('checkbox-switcher'),
                        ]) !!}
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Leave all items unselected to include all of them.', 'daytidy') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-months {{ \DayTidy\Html::get_daytidy_class('accordion') }} {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::WEEKLY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-12">
                    <button type="button" class="daytidy-toggle-bar {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'toggle-bar']) }} daytidy-focus-ring" data-toggle="#daytidy_recurrence_months_checkboxes" aria-controls="daytidy_recurrence_months_checkboxes" aria-expanded="{{ count($months) ? 'true' : 'false' }}">
                        <span class="daytidy-recurrence-section-label">{{ esc_html__('Months', 'daytidy') }}</span>
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--up-arrow-s {{ count($months) ? '' : 'daytidy-is-hidden' }}"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s {{ count($months) ? 'daytidy-is-hidden' : '' }}"></span></span>
                        </span>
                        <span class="daytidy-subtitle {{ \DayTidy\Html::get_daytidy_class('description--md') }}">{{ esc_html__('Leave all items unselected to include all of them.', 'daytidy') }}</span>
                    </button>
                    <div class="daytidy-recurrence-items {{ count($months) ? '' : 'daytidy-is-hidden' }}" id="daytidy_recurrence_months_checkboxes">
                        {!! \DayTidy\Forms\Fields\Checkboxes::html([
                            'name' => 'daytidy[months][]',
                            'value' => \Webilia\WP\Helpers\Arr::ternary($data, 'daytidy_months', []),
                            'options' => \DayTidy\Data\Months::get(),
                            'class' => \DayTidy\Html::get_daytidy_class('checkbox-switcher'),
                        ]) !!}
                    </div>
                </div>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-setpos {{ \DayTidy\Html::get_daytidy_class('accordion') }} {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">
            <div class="daytidy-row">
                <div class="daytidy-col-12">
                    <button type="button" class="daytidy-toggle-bar {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'toggle-bar']) }} daytidy-focus-ring" data-toggle="#daytidy_recurrence_setpos_checkboxes" aria-controls="daytidy_recurrence_setpos_checkboxes" aria-expanded="{{ count($setpos) ? 'true' : 'false' }}">
                        <span class="daytidy-recurrence-section-label">{{ esc_html__('Nth Instance', 'daytidy') }}</span>
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--up-arrow-s {{ count($setpos) ? '' : 'daytidy-is-hidden' }}"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s {{ count($setpos) ? 'daytidy-is-hidden' : '' }}"></span></span>
                        </span>
                        <span class="daytidy-subtitle {{ \DayTidy\Html::get_daytidy_class('description--md') }}">{{ esc_html__('Select the items you want to include.', 'daytidy') }}</span>
                    </button>
                    <div class="daytidy-recurrence-items {{ count($setpos) ? '' : 'daytidy-is-hidden' }}" id="daytidy_recurrence_setpos_checkboxes">
                        {!! \DayTidy\Forms\Fields\Checkboxes::html([
                            'name' => 'daytidy[setpos][]',
                            'value' => \Webilia\WP\Helpers\Arr::ternary($data, 'daytidy_setpos', []),
                            'options' => \DayTidy\Data\RepeatTypes::setPositions(),
                            'class' => \DayTidy\Html::get_daytidy_class('checkbox-switcher'),
                        ]) !!}
                    </div>
                </div>
            </div>
        </div>

        <div class="daytidy-recurrence-section daytidy-recurrence-section-preview {{ \DayTidy\Html::get_daytidy_class('accordion') }}">
            <div>
                <div class="daytidy-row">
                    <div class="daytidy-col-12">
                        <button type="button" class="daytidy-toggle-bar {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'toggle-bar']) }} daytidy-focus-ring" data-toggle="#daytidy_recurrence_advanced_options" aria-controls="daytidy_recurrence_advanced_options" aria-expanded="false">
                            <span class="daytidy-recurrence-section-label">{{ esc_html__('Advanced Options', 'daytidy') }}</span>
                            <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                                <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--up-arrow-s daytidy-is-hidden"></span></span>
                                <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s"></span></span>
                            </span>
                            <span class="daytidy-subtitle {{ \DayTidy\Html::get_daytidy_class('description--md') }}">{{ esc_html__('More date and time options...', 'daytidy') }}</span>
                        </button>
                        <div class="daytidy-recurrence-items daytidy-is-hidden" id="daytidy_recurrence_advanced_options">
                            <div class="daytidy-schedule-timezone-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                <div class="daytidy-col-2">{!! \DayTidy\Forms\Tags\Label::required([
                                    'for' => 'daytidy_timezone',
                                    'title' => esc_html__('Timezone', 'daytidy'),
                                    'class' => 'daytidy-field-label',
                                ]) !!}</div>
                                <div class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">{!! \DayTidy\Forms\Fields\Timezones::html([
                                    'name' => 'daytidy[timezone]',
                                    'id' => 'daytidy_timezone',
                                    'value' => $data['daytidy_timezone'] ?? 'global',
                                    'required' => true,
                                ]) !!}
                                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Timezone for this offering’s sessions.', 'daytidy') }}</p>
                                </div>

                                @php(do_action('DayTidy/A__views/metaboxes/offering/schedule__advanced_options', $data))
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <hr class="{{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::WEEKLY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">

        <div class="daytidy-recurrence-section daytidy-recurrence-section-preview {{ $metabox->dependent([\DayTidy\Data\RepeatTypes::MINUTELY, \DayTidy\Data\RepeatTypes::HOURLY, \DayTidy\Data\RepeatTypes::DAILY, \DayTidy\Data\RepeatTypes::WEEKLY, \DayTidy\Data\RepeatTypes::MONTHLY, \DayTidy\Data\RepeatTypes::YEARLY]) }}">
            <div>
                <div class="daytidy-row">
                    <div class="daytidy-col-12">
                        <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">
                            {{ esc_html__('Preview', 'daytidy') }}
                        </h4>
                        <p class="daytidy-subtitle {{ \DayTidy\Html::get_daytidy_class('description--md') }}">{{ esc_html__('Preview offering sessions based on your configuration...', 'daytidy') }}</p>
                        <div id="daytidy-recurrence-preview"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {!! $metabox->post_type ? $metabox->post_type->nonce_field() : '' !!}

</div>
