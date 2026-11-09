<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-form-builder-option">
    <div class="daytidy-row">
        <div class="daytidy-col-6">
            <div class="daytidy-row">
                <div class="daytidy-col-12">
                    <input type="text" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-form-builder-option-value" name="{{ $name }}[{{ $field_id }}][options][{{ $option_id }}]" value="{!! esc_attr($option ?? '') !!}" title="{!! esc_attr__('Option Value', 'daytidy') !!}">
                </div>
            </div>
        </div>
        <div class="daytidy-col-3 daytidy-text-start daytidy-need-hover">
            <span data-id="{{ $field_id }}" data-option-id="{{ $option_id }}" class="daytidy-option-sortable-handle"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--move"></span></span></span>
            <button type="button" data-id="{{ $field_id }}" data-option-id="{{ $option_id }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-trash daytidy-option-trash" aria-label="{{ esc_attr__('Remove option', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span></button>
        </div>
    </div>
</div>
