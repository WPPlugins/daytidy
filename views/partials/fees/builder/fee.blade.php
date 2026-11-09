<?php defined('ABSPATH') || exit; ?>

@php
    $fee_types = \DayTidy\Data\Fees::types();
    $fee_type = $fee['type'] ?? \DayTidy\Data\Fees::PERCENTAGE;
    $fee_label = $fee['label'] ?? __('Fee', 'daytidy');
    $fee_amount = trim((string) ($fee['amount'] ?? 0));

    if (is_numeric($fee_amount) && strpos($fee_amount, '.') !== false) {
        $fee_amount = rtrim(rtrim($fee_amount, '0'), '.');
    }

    $fee_amount = $fee_amount === '' ? '0' : $fee_amount;
    $fee_summary = sprintf('%1$s: %2$s', $fee_amount, $fee_types[$fee_type] ?? $fee_type);
@endphp

<li class="daytidy-fees-builder-fee daytidy-hover-able" data-empty-label="{{ esc_attr__('Fee', 'daytidy') }}">
    <div class="daytidy-row daytidy-fees-builder-item-header">
        <div class="daytidy-col-9 daytidy-fees-builder-item-title">
            <span class="daytidy-sortable-handle"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--move"></span></span></span>
            <span class="daytidy-fees-builder-title-toggle">
                <span class="daytidy-fees-builder-label-text">{{ $fee_label }}</span>
                <span class="daytidy-muted daytidy-fees-builder-summary">{{ $fee_summary }}</span>
            </span>
        </div>
        <div class="daytidy-col-3 daytidy-text-end daytidy-need-hover daytidy-fees-builder-item-actions">
            <button type="button" data-id="{{ $fee_id }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-gear daytidy-fees-builder-toggle-options" aria-label="{{ esc_attr__('Edit fee options', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--settings" aria-hidden="true"></span></span></button>
            <button type="button" data-id="{{ $fee_id }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-trash" aria-label="{{ esc_attr__('Remove fee', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span></button>
        </div>
    </div>
    <div class="daytidy-row daytidy-pool-options daytidy-is-hidden">
        <div class="daytidy-col-12">
            <div class="daytidy-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fees-{{ $fee_id }}-label" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Label', 'daytidy') }}</label>
                    <input id="{{ $id }}-fees-{{ $fee_id }}-label" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-fees-builder-label" type="text" name="{{ $name }}[{{ $fee_id }}][label]" value="{!! esc_attr($fee['label'] ?? '') !!}">
                </div>
            </div>
            <div class="daytidy-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fees-{{ $fee_id }}-type" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Type', 'daytidy') }}</label>
                    {!! \DayTidy\Forms\Fields\Select::html([
                        'name' => $name.'['.$fee_id.'][type]',
                        'id' => $id.'-fees-'.$fee_id.'-type',
                        'options' => \DayTidy\Data\Fees::types(),
                        'value' => $fee['type'] ?? \DayTidy\Data\Fees::PERCENTAGE,
                        'class' => 'daytidy-fees-builder-type',
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} {{ esc_attr($description_class ?? '') }}">{{ esc_html__('Choose how this fee is calculated. Flat fees are added directly, percentage fees are calculated from the subtotal.', 'daytidy') }}</p>
                </div>
            </div>
            <div class="daytidy-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fees-{{ $fee_id }}-amount" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Amount', 'daytidy') }}</label>
                    {!! \DayTidy\Forms\Fields\Number::html([
                        'name' => $name.'['.$fee_id.'][amount]',
                        'id' => $id.'-fees-'.$fee_id.'-amount',
                        'value' => $fee['amount'] ?? 0,
                        'class' => 'daytidy-fees-builder-amount',
                        'attributes' => [
                            'min' => 0,
                            'step' => 0.01
                        ]
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} {{ esc_attr($description_class ?? '') }}">{{ esc_html__('If the type is Percentage, enter only the percent value (e.g., 15 for 15%).', 'daytidy') }}</p>
                </div>
            </div>
            <div class="daytidy-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fees-{{ $fee_id }}-taxable" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Taxable', 'daytidy') }}</label>
                    <div class="daytidy-fees-builder-taxable-control">
                        {!! \DayTidy\Form::switcher([
                            'name' => $name.'['.$fee_id.'][taxable]',
                            'id' => $id.'-fees-'.$fee_id.'-taxable',
                            'value' => !empty($fee['taxable']) ? 1 : 0,
                        ]) !!}
                    </div>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} {{ esc_attr($description_class ?? '') }}">{{ esc_html__('Apply tax to this fee.', 'daytidy') }}</p>
                </div>
            </div>
        </div>
    </div>
</li>
