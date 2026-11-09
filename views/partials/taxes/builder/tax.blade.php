<?php defined('ABSPATH') || exit; ?>

@php
    $tax_label = $tax['label'] ?? __('Tax', 'daytidy');
    $tax_rate = trim((string) ($tax['rate'] ?? 0));

    if (is_numeric($tax_rate) && strpos($tax_rate, '.') !== false) {
        $tax_rate = rtrim(rtrim($tax_rate, '0'), '.');
    }

    $tax_rate = $tax_rate === '' ? '0' : $tax_rate;
@endphp

<li class="daytidy-taxes-builder-tax daytidy-hover-able" data-empty-label="{{ esc_attr__('Tax', 'daytidy') }}">
    <div class="daytidy-row daytidy-taxes-builder-item-header">
        <div class="daytidy-col-9 daytidy-taxes-builder-item-title">
            <span class="daytidy-sortable-handle"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--move"></span></span></span>
            <span class="daytidy-taxes-builder-title-toggle">
                <span class="daytidy-taxes-builder-label-text">{{ $tax_label }}</span>
                <span class="daytidy-muted daytidy-taxes-builder-summary">{{ $tax_rate }}%</span>
            </span>
        </div>
        <div class="daytidy-col-3 daytidy-text-end daytidy-need-hover daytidy-taxes-builder-item-actions">
            <input type="hidden" name="{{ $name }}[{{ $tax_id }}][type]" value="{!! esc_attr(\DayTidy\Data\Fees::PERCENTAGE) !!}">
            <button type="button" data-id="{{ $tax_id }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-gear daytidy-taxes-builder-toggle-options" aria-label="{{ esc_attr__('Edit tax options', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--settings" aria-hidden="true"></span></span></button>
            <button type="button" data-id="{{ $tax_id }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-trash" aria-label="{{ esc_attr__('Remove tax', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span></button>
        </div>
    </div>
    <div class="daytidy-row daytidy-pool-options daytidy-is-hidden">
        <div class="daytidy-col-12">
            <div class="daytidy-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-taxes-{{ $tax_id }}-label" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Tax Name', 'daytidy') }}</label>
                    <input id="{{ $id }}-taxes-{{ $tax_id }}-label" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-taxes-builder-label" type="text" name="{{ $name }}[{{ $tax_id }}][label]" value="{!! esc_attr($tax['label'] ?? '') !!}">
                </div>
            </div>
            <div class="daytidy-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-taxes-{{ $tax_id }}-rate" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Rate (%s)', 'daytidy') }}</label>
                    {!! \DayTidy\Forms\Fields\Number::html([
                        'name' => $name.'['.$tax_id.'][rate]',
                        'id' => $id.'-taxes-'.$tax_id.'-rate',
                        'value' => $tax['rate'] ?? 0,
                        'class' => 'daytidy-taxes-builder-rate',
                        'attributes' => [
                            'min' => 0,
                            'max' => 100,
                            'step' => 0.01
                        ]
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} {{ esc_attr($description_class ?? '') }}">{{ esc_html__('Enter only the percent value (e.g., 15 for 15%).', 'daytidy') }}</p>
                </div>
            </div>
            <div class="daytidy-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-taxes-{{ $tax_id }}-admin-note" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Admin Note', 'daytidy') }}</label>
                    {!! \DayTidy\Forms\Fields\Textarea::html([
                        'name' => $name.'['.$tax_id.'][admin_note]',
                        'id' => $id.'-taxes-'.$tax_id.'-admin-note',
                        'value' => $tax['admin_note'] ?? ''
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} {{ esc_attr($description_class ?? '') }}">{{ esc_html__('Add any internal notes or details about this tax, such as where it applies or special conditions. This information is for admin use only and wonâ€™t be visible to customers.', 'daytidy') }}</p>
                </div>
            </div>
        </div>
    </div>
</li>
