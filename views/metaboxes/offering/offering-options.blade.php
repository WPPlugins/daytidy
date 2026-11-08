<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-metabox-options"
    data-offering-id="{{ $post_id }}"
    data-next-option="{{ $new_option_id }}"
>
    @php($option_label = $labels['option'] ?? esc_html__('Option', 'daytidy'))
    @php($option_plural_label = $labels['option_plural'] ?? esc_html__('Options', 'daytidy'))
    @php($option_plural_lower = strtolower(wp_strip_all_tags($option_plural_label)))
    @php($offering_type = \DayTidy\Data\OfferingTypes::normalize((string) ($data['daytidy_offering_type'] ?? \DayTidy\Data\OfferingTypes::DEFAULT)))
    @php($resource_managed_types = \DayTidy\Data\OfferingTypes::resourceManagedTypes())
    @php($resource_managed_type_attr = \DayTidy\Data\OfferingTypes::resourceManagedTypesAttribute())

    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}" data-daytidy-offering-label="option_plural">{{ $option_plural_label }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Create the choices customers can select when booking this offering.', 'daytidy') }}</p>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-10">
            <p
                class="description {{ \DayTidy\Html::get_daytidy_class('description--md') }}"
                data-daytidy-offering-label="option_plural"
                data-daytidy-offering-label-template="{{ esc_attr__('Feel free to create multiple {label} and provide the best choices to your users.', 'daytidy') }}"
                data-daytidy-offering-label-transform="lower"
            >{{ sprintf(__('Feel free to create multiple %s and provide the best choices to your users.', 'daytidy'), $option_plural_lower) }}</p>
        </div>
        <div class="daytidy-col-2 daytidy-text-end">
            <button
                type="button"
                class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary daytidy-options-add-option-button"
                data-daytidy-offering-label="option"
                data-daytidy-offering-label-template="{{ esc_attr__('Add {label}', 'daytidy') }}"
            >{{ sprintf(esc_html__('Add %s', 'daytidy'), $option_label) }}</button>
        </div>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-12">
            @if (count($options))
                <div class="daytidy-options-wrapper">
                    @foreach ($options as $option_id => $option)
                        @include('partials.option', [
                            'option_id' => $option_id,
                            'option' => $option,
                            'labels' => $labels,
                            'resource_options' => $resource_options,
                            'resource_selection_modes' => $resource_selection_modes,
                            'option_capacity_behaviors' => $option_capacity_behaviors,
                            'offering_type' => $offering_type,
                            'resource_managed_types' => $resource_managed_types,
                            'resource_managed_type_attr' => $resource_managed_type_attr,
                        ])
                    @endforeach
                </div>
            @else
                <div class="daytidy-options-wrapper"></div>
            @endif
        </div>
    </div>
    <div class="daytidy-option-template daytidy-is-hidden">
        @include('partials.option', [
            'option_id' => ':o:',
            'option' => [],
            'labels' => $labels,
            'resource_options' => $resource_options,
            'resource_selection_modes' => $resource_selection_modes,
            'option_capacity_behaviors' => $option_capacity_behaviors,
            'offering_type' => $offering_type,
            'resource_managed_types' => $resource_managed_types,
            'resource_managed_type_attr' => $resource_managed_type_attr,
        ])
    </div>
</div>
