<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-builder daytidy-taxes-builder"
    id="{{ $id }}"
    data-name="{{ $name }}"
    data-next-tax="{{ \Webilia\WP\Helpers\Arr::filled($taxes) ? max(array_keys($taxes)) + 1 : 0 }}"
>
    <div class="daytidy-row daytidy-builder-toolbar">
        <div class="daytidy-col-1">
            <h3 class="{{ esc_attr(!empty($title_class) ? $title_class : \DayTidy\Html::get_daytidy_class('title--lg')) }}">{{ esc_html__('Tax', 'daytidy') }}</h3>
        </div>
        <div class="daytidy-col-2 daytidy-text-start">
            {!! \DayTidy\Forms\Tags\Button::html([
                'id' => $id.'-add-button',
                'label' => esc_html__('Add', 'daytidy'),
                'class' => 'wui-button daytidy-taxes-builder-add-button'
            ]) !!}
        </div>
    </div>

    <div class="daytidy-row daytidy-form-one-and-half-space">
        <div class="daytidy-col-12">
            @if (count($taxes))
                <ul class="daytidy-pool daytidy-builder-pool" id="{{ $id }}-tax-builder">
                    @foreach ($taxes as $tax_id => $tax)
                        @include('partials.taxes.builder.tax', [
                            'tax_id' => $tax_id,
                            'type' => $tax['type'] ?? 'text',
                            'tax' => $tax,
                            'name' => $name,
                            'description_class' => $description_class ?? ''
                        ])
                    @endforeach
                </ul>
            @else
                <ul class="daytidy-pool daytidy-builder-pool" id="{{ $id }}-tax-builder"></ul>
            @endif
        </div>
    </div>

    <div class="daytidy-is-hidden">
        <div class="daytidy-taxes-builder-tax-template">
            @include('partials.taxes.builder.tax', [
                'tax_id' => ':d:',
                'type' => \DayTidy\Data\Fees::PERCENTAGE,
                'tax' => [],
                'name' => $name,
                'description_class' => $description_class ?? ''
            ])
        </div>
    </div>
</div>
