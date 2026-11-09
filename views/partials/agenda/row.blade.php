<?php defined('ABSPATH') || exit; ?>

<div
    class="daytidy-agenda-day-row daytidy-hover-able"
    data-day-id="{{ $day_id }}"
    data-row-id="{{ $row_id }}"
>
    <div class="daytidy-row">
        <div class="daytidy-col-12 daytidy-agenda-day-row-actions">
            <div class="daytidy-col-8 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-title">{{ esc_html__('Title', 'daytidy') }}</label>
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                       type="text"
                       name="daytidy[agenda][{{ $day_id }}][rows][{{ $row_id }}][title]"
                       id="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-title"
                       title="{!! esc_attr__('Title', 'daytidy') !!}"
                       placeholder="{!! esc_attr__('Title', 'daytidy') !!}"
                       value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($row, 'title', '')) !!}"
                >
            </div>
            <div class="daytidy-col-4">
                <button type="button" class="wui-button--icon wui-button--tertiary wui-button daytidy-agenda-day-row-remove" data-day-id="{{ $day_id }}" data-row-id="{{ $row_id }}" aria-label="{{ esc_attr__('Remove', 'daytidy') }}">
                    <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span>
                </button>
            </div>
        </div>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <label for="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-start" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ __('Start', 'daytidy') }}</label>
            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                type="text"
                name="daytidy[agenda][{{ $day_id }}][rows][{{ $row_id }}][start]"
                id="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-start"
                title="{!! esc_attr__('Start Hour', 'daytidy') !!}"
                placeholder="{!! esc_attr__('08:00, 8am', 'daytidy') !!}"
                value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($row, 'start', '')) !!}"
            >
        </div>
        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <label for="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-end" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ __('End', 'daytidy') }}</label>
            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                type="text"
                name="daytidy[agenda][{{ $day_id }}][rows][{{ $row_id }}][end]"
                id="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-end"
                title="{!! esc_attr__('End Hour', 'daytidy') !!}"
                placeholder="{!! esc_attr__('08:30, 8:30am', 'daytidy') !!}"
                value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($row, 'end', '')) !!}"
            >
        </div>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-description">{{ esc_html__('Description', 'daytidy') }}</label>
            <textarea class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-textarea daytidy-textarea"
                type="text"
                name="daytidy[agenda][{{ $day_id }}][rows][{{ $row_id }}][description]"
                id="daytidy-agenda-{{ $day_id }}-rows-{{ $row_id }}-description"
                title="{!! esc_attr__('Description', 'daytidy') !!}"
                placeholder="{!! esc_attr__('Enter your description here...', 'daytidy') !!}"
            >{!! esc_textarea(\Webilia\WP\Helpers\Arr::ternary($row, 'description', '')) !!}</textarea>
        </div>
    </div>
</div>
