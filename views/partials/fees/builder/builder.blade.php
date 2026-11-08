<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-builder daytidy-fees-builder"
    id="{{ $id }}"
    data-name="{{ $name }}"
    data-next-fee="{{ \Webilia\WP\Helpers\Arr::filled($fees) ? max(array_keys($fees)) + 1 : 0 }}"
>
    <div class="daytidy-row daytidy-builder-toolbar">
        <div class="daytidy-col-1">
            <h3 class="{{ esc_attr(!empty($title_class) ? $title_class : \DayTidy\Html::get_daytidy_class('title--lg')) }}">{{ esc_html__('Fees', 'daytidy') }}</h3>
        </div>
        <div class="daytidy-col-2 daytidy-text-start">
            {!! \DayTidy\Forms\Tags\Button::html([
                'id' => $id.'-add-button',
                'label' => esc_html__('Add', 'daytidy'),
                'class' => 'wui-button daytidy-fees-builder-add-button'
            ]) !!}
        </div>
    </div>

    <div class="daytidy-row daytidy-form-one-and-half-space">
        <div class="daytidy-col-12">
            @if (count($fees))
                <ul class="daytidy-pool daytidy-builder-pool" id="{{ $id }}-fee-builder">
                    @foreach ($fees as $fee_id => $fee)
                        @include('partials.fees.builder.fee', [
                            'field_id' => $fee_id,
                            'type' => $fee['type'] ?? 'text',
                            'field' => $fee,
                            'name' => $name,
                            'description_class' => $description_class ?? ''
                        ])
                    @endforeach
                </ul>
            @else
                <ul class="daytidy-pool daytidy-builder-pool" id="{{ $id }}-fee-builder"></ul>
            @endif
        </div>
    </div>

    <div class="daytidy-is-hidden">
        <div class="daytidy-fees-builder-fee-template">
            @include('partials.fees.builder.fee', [
                'fee_id' => ':d:',
                'type' => \DayTidy\Data\Fees::PERCENTAGE,
                'fee' => [],
                'name' => $name,
                'description_class' => $description_class ?? ''
            ])
        </div>
    </div>
</div>
