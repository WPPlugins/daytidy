<?php defined('ABSPATH') || exit; ?>

<div
    class="daytidy-agenda-day"
    data-day-id="{{ $day_id }}"
    data-next-row="{{ \Webilia\WP\Helpers\Arr::isset_and_array($day, 'rows') ? count($day['rows']) : 0 }}"
>
    <div class="daytidy-row">
        <div class="daytidy-col-10 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-agenda-{{ $day_id }}-title">{{ esc_html__('Day Title', 'daytidy') }}</label>
            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                type="text"
                id="daytidy-agenda-{{ $day_id }}-title"
                name="daytidy[agenda][{{ $day_id }}][title]"
                title="{!! esc_attr__('Day Title', 'daytidy') !!}"
                placeholder="{!! esc_attr__('Day Title', 'daytidy') !!}"
                value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($day, 'title', '')) !!}"
            >
        </div>
        <div class="daytidy-col-2 daytidy-text-end daytidy-agenda-day-actions">
            <button type="button" class="wui-button--icon wui-button--tertiary wui-button daytidy-agenda-day-add-row" title="{{ esc_attr__('Add Row', 'daytidy') }}" aria-label="{{ esc_attr__('Add Row', 'daytidy') }}" data-day-id="{{ $day_id }}">
                <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--add-plus" aria-hidden="true"></span></span>
            </button>
            <button type="button" class="wui-button--icon wui-button--tertiary wui-button daytidy-agenda-day-remove" title="{{ esc_attr__('Remove', 'daytidy') }}" aria-label="{{ esc_attr__('Remove', 'daytidy') }}" data-day-id="{{ $day_id }}">
                <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span>
            </button>
        </div>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-12">
            @if (\Webilia\WP\Helpers\Arr::isset_and_array($day, 'rows'))
                <div class="daytidy-agenda-day-row-wrapper">
                    @foreach ($day['rows'] as $row_id => $row)
                        @include('partials.agenda.row', ['day_id' => $day_id, 'row_id' => $row_id, 'row' => $row])
                    @endforeach
                </div>
            @else
                <div class="daytidy-agenda-day-row-wrapper"></div>
            @endif
        </div>
    </div>
</div>
