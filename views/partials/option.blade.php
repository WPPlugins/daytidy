<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-option daytidy-hover-able"
    data-option-id="{{ $option_id }}"
>
    @php
        $option_label = $labels['option'] ?? esc_html__('Option', 'daytidy');
        $option_plural_label = $labels['option_plural'] ?? esc_html__('Options', 'daytidy');
        $scheduling = isset($option['scheduling']) && is_array($option['scheduling']) ? $option['scheduling'] : [];
        $duration = isset($scheduling['duration']) && is_array($scheduling['duration']) ? $scheduling['duration'] : [];
        $eligible_resource_ids = isset($scheduling['eligible_resource_ids']) && is_array($scheduling['eligible_resource_ids'])
            ? array_map('absint', $scheduling['eligible_resource_ids'])
            : [];
        $resource_options = $resource_options ?? [];
        $resource_selection_modes = $resource_selection_modes ?? \DayTidy\Data\ResourceSelectionModes::get();
        $option_capacity_behaviors = $option_capacity_behaviors ?? \DayTidy\Data\OptionCapacityBehaviors::get();
        $offering_type = \DayTidy\Data\OfferingTypes::normalize((string) ($offering_type ?? \DayTidy\Data\OfferingTypes::DEFAULT));
        $resource_managed_types = isset($resource_managed_types) && is_array($resource_managed_types)
            ? $resource_managed_types
            : \DayTidy\Data\OfferingTypes::resourceManagedTypes();
        $resource_managed_type_attr = (string) ($resource_managed_type_attr ?? \DayTidy\Data\OfferingTypes::resourceManagedTypesAttribute());
        $resource_managed_visible = in_array($offering_type, $resource_managed_types, true);
        $resource_selection_mode = \DayTidy\Data\ResourceSelectionModes::normalize(
            (string) ($scheduling['resource_selection_mode'] ?? \DayTidy\Data\ResourceSelectionModes::NONE)
        );
        $capacity_behavior = \DayTidy\Data\OptionCapacityBehaviors::normalize(
            (string) ($scheduling['capacity_behavior'] ?? \DayTidy\Data\OptionCapacityBehaviors::OPTION_COUNT)
        );
        $option_dom_id = (string) $option_id === ':o:' ? 'daytidy_option_template' : (string) $option_id;
        $scheduling_modal_id = 'daytidy_offering_options_' . $option_dom_id . '_scheduling_modal';
        $duration_days = absint($duration['days'] ?? 0);
        $duration_hours = absint($duration['hours'] ?? 0);
        $duration_minutes = absint($duration['minutes'] ?? 0);
        $buffer_before_minutes = absint($scheduling['buffer_before_minutes'] ?? 0);
        $buffer_after_minutes = absint($scheduling['buffer_after_minutes'] ?? 0);
        $resource_assignment_enabled = $resource_selection_mode !== \DayTidy\Data\ResourceSelectionModes::NONE;
        $resource_dependent_class = $resource_assignment_enabled ? '' : ' daytidy-is-hidden';
        $resource_dependent_attrs = $resource_assignment_enabled ? '' : ' hidden aria-hidden="true"';
        $scheduling_summary_parts = [];
        $scheduling_summary_parts[] = ($duration_days || $duration_hours || $duration_minutes)
            ? esc_html__('Custom duration', 'daytidy')
            : esc_html__('Inherits offering duration', 'daytidy');
        if ($buffer_before_minutes || $buffer_after_minutes)
        {
            $scheduling_summary_parts[] = esc_html__('Buffers enabled', 'daytidy');
        }
        $scheduling_summary_parts[] = $resource_selection_modes[$resource_selection_mode] ?? esc_html__('No resource required', 'daytidy');
        if ($resource_assignment_enabled)
        {
            $scheduling_summary_parts[] = count($eligible_resource_ids)
                ? sprintf(esc_html__('%d eligible resources', 'daytidy'), count($eligible_resource_ids))
                : esc_html__('Any active resource', 'daytidy');
        }
        $scheduling_summary = implode(' · ', $scheduling_summary_parts);
    @endphp

    <div class="daytidy-row daytidy-option-name-row">
        <div class="daytidy-col-10 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_title"
                    data-daytidy-offering-label="option"
                    data-daytidy-offering-label-template="{{ esc_attr__('{label} Name', 'daytidy') }}"
            >{{ sprintf(esc_html__('%s Name', 'daytidy'), $option_label) }}</label>
            <input
                    type="hidden"
                    name="daytidy[options][{{ $option_id }}][id]"
                    value="{!! esc_attr($option_id) !!}"
            >
            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                   type="text"
                   id="daytidy_offering_options_{{ $option_id }}_title"
                   name="daytidy[options][{{ $option_id }}][title]"
                   title="{!! esc_attr(sprintf(__('%s Title', 'daytidy'), $option_label)) !!}"
                   data-daytidy-offering-label-attr="title"
                   data-daytidy-offering-label-attr-key="option"
                   data-daytidy-offering-label-attr-template="{!! esc_attr__('{label} Title', 'daytidy') !!}"
                   placeholder="{!! esc_attr__('Standard, Premium, Free, ...', 'daytidy') !!}"
                   value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($option, 'title', '')) !!}"
            >
        </div>
        <div class="daytidy-col-2 daytidy-option-delete">
            <button type="button" class="wui-button--icon wui-button--tertiary wui-button daytidy-option-remove" title="{{ esc_attr__('Remove', 'daytidy') }}" aria-label="{{ esc_attr__('Remove', 'daytidy') }}" data-option-id="{{ $option_id }}">
                <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span>
            </button>
        </div>
    </div>
    <div class="daytidy-row daytidy-option-main-row">
        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <label
                class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                for="daytidy_offering_options_{{ $option_id }}_price"
            >{{ esc_html__('Price', 'daytidy') }}</label>
            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                type="number"
                id="daytidy_offering_options_{{ $option_id }}_price"
                name="daytidy[options][{{ $option_id }}][price]"
                title="{!! esc_attr__('Option Price', 'daytidy') !!}"
                placeholder="199.97"
                min="0"
                step=".01"
                value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($option, 'price', '')) !!}"
            >
        </div>
        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <div class="daytidy-option-count-header">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_count"
                >{{ esc_html__('Count', 'daytidy') }}</label>
            </div>
            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                type="number"
                id="daytidy_offering_options_{{ $option_id }}_count"
                name="daytidy[options][{{ $option_id }}][count]"
                title="{!! esc_attr(sprintf(__('Available %s', 'daytidy'), $option_plural_label)) !!}"
                data-daytidy-offering-label-attr="title"
                data-daytidy-offering-label-attr-key="option_plural"
                data-daytidy-offering-label-attr-template="{!! esc_attr__('Available {label}', 'daytidy') !!}"
                placeholder="20"
                min="0"
                step="1"
                value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($option, 'count', '')) !!}"
            >
        </div>
    </div>
    <div class="daytidy-option-advanced-section {{ \DayTidy\Html::get_daytidy_class('accordion') }}">
    <button
        type="button"
        class="daytidy-option-advanced-options-trigger {{ \DayTidy\Html::get_daytidy_class('accordion-header') }} daytidy-toggle-simple"
        data-for="#daytidy_offering_options_{{ $option_id }}_advanced_options"
        data-all=".daytidy-option-advanced-options"
        aria-controls="daytidy_offering_options_{{ $option_id }}_advanced_options"
        aria-expanded="false"
    >
        <span
            class="daytidy-option-advanced-options-label"
            data-daytidy-offering-label="option"
            data-daytidy-offering-label-template="{{ esc_attr__('Advanced {label} Settings', 'daytidy') }}"
        >{{ sprintf(esc_html__('Advanced %s Settings', 'daytidy'), $option_label) }}</span>
        <span class="daytidy-option-advanced-options-rule" aria-hidden="true"></span>
        <span class="daytidy-option-advanced-options-indicator {{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s"></span></span></span>
    </button>
    <div
        class="daytidy-option-advanced-options {{ \DayTidy\Html::get_daytidy_class('accordion-body') }} daytidy-is-hidden"
        id="daytidy_offering_options_{{ $option_id }}_advanced_options"
        aria-hidden="true"
    >
        <div class="daytidy-row">
            <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_public_description"
                >{{ esc_html__('Public Description', 'daytidy') }}</label>
                <textarea class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-textarea daytidy-textarea"
                    name="daytidy[options][{{ $option_id }}][public_description]"
                    id="daytidy_offering_options_{{ $option_id }}_public_description"
                    placeholder="{!! esc_attr__('It may display to users before purchase ...', 'daytidy') !!}"
                >{!! esc_textarea(\Webilia\WP\Helpers\Arr::ternary($option, 'public_description', '')) !!}</textarea>
            </div>
            <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_private_description"
                >{{ esc_html__('Private Description', 'daytidy') }}</label>
                <textarea class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-textarea daytidy-textarea"
                    name="daytidy[options][{{ $option_id }}][private_description]"
                    id="daytidy_offering_options_{{ $option_id }}_private_description"
                    placeholder="{!! esc_attr__('Shown after purchase in emails and invoice ...', 'daytidy') !!}"
                >{!! esc_textarea(\Webilia\WP\Helpers\Arr::ternary($option, 'private_description', '')) !!}</textarea>
            </div>
        </div>
        <div class="daytidy-row">
            <div class="daytidy-col-3 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_min_buy"
                >{{ esc_html__('Minimum', 'daytidy') }}</label>
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                    type="number"
                    id="daytidy_offering_options_{{ $option_id }}_min_buy"
                    name="daytidy[options][{{ $option_id }}][min_buy]"
                    title="{!! esc_attr__('Minimum per booking', 'daytidy') !!}"
                    placeholder="{!! esc_attr__('Minimum per booking', 'daytidy') !!}"
                    min="0"
                    step="1"
                    value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($option, 'min_buy', 0)) !!}"
                >
            </div>
            <div class="daytidy-col-3 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_max_buy"
                >{{ esc_html__('Maximum', 'daytidy') }}</label>
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                    type="number"
                    id="daytidy_offering_options_{{ $option_id }}_max_buy"
                    name="daytidy[options][{{ $option_id }}][max_buy]"
                    title="{!! esc_attr__('Maximum per booking', 'daytidy') !!}"
                    placeholder="{!! esc_attr__('Maximum per booking', 'daytidy') !!}"
                    min="0"
                    step="1"
                    value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($option, 'max_buy', '')) !!}"
                >
            </div>
            <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_seats"
                >{{ esc_html__('Included Seats', 'daytidy') }}</label>
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                    type="number"
                    id="daytidy_offering_options_{{ $option_id }}_seats"
                    name="daytidy[options][{{ $option_id }}][seats]"
                    title="{!! esc_attr__('Number of seats included in the option', 'daytidy') !!}"
                    placeholder="{!! esc_attr__('1 for individual, 2 for couple, 4 for family, etc.', 'daytidy') !!}"
                    min="1"
                    step="1"
                    value="{!! esc_attr(\Webilia\WP\Helpers\Arr::ternary($option, 'seats', 1)) !!}"
                >
            </div>
        </div>
        <div
            class="daytidy-option-resource-managed-settings {{ $resource_managed_visible ? '' : 'daytidy-is-hidden' }}"
            data-daytidy-offering-type-visible="{{ esc_attr($resource_managed_type_attr) }}"
            @if (!$resource_managed_visible) hidden aria-hidden="true" @endif
        >
            @php ob_start(); @endphp
            <div class="daytidy-option-scheduling-settings" data-daytidy-option-scheduling-settings>
                {!! \Webilia\UI\Notice::render(array_merge(['tone' => 'info', 'message_html' => wp_kses_post(esc_html__('Use these rules only when this service needs a different duration, cleanup time, or staff/room/table assignment. Leave fields at their defaults to inherit the offering schedule.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')], ['class' => 'daytidy-rounded daytidy-option-scheduling-guide'])) !!}
                <section class="daytidy-option-scheduling-section">
                    <div class="daytidy-option-scheduling-section-header">
                        <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Duration and Buffers', 'daytidy') }}</h4>
                        <p class="description {{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Duration controls how long the selected resource is occupied. Buffers reserve extra time before or after the customer-facing session.', 'daytidy') }}</p>
                    </div>
                    <div class="daytidy-row">
                        <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            <label
                                class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                                for="daytidy_offering_options_{{ $option_id }}_duration_days"
                            >{{ esc_html__('Duration Override', 'daytidy') }}</label>
                            <div class="daytidy-option-duration-inputs">
                                <input
                                    type="number"
                                    id="daytidy_offering_options_{{ $option_id }}_duration_days"
                                    name="daytidy[options][{{ $option_id }}][scheduling][duration][days]"
                                    title="{!! esc_attr__('Days', 'daytidy') !!}"
                                    placeholder="{!! esc_attr__('Days', 'daytidy') !!}"
                                    min="0"
                                    step="1"
                                    value="{!! esc_attr($duration_days ?: '') !!}"
                                    class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-option-duration-days"
                                >
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy_offering_options_{{ $option_id }}_duration_hours">{{ esc_html__('Duration hours', 'daytidy') }}</label>
                                <input
                                    type="number"
                                    id="daytidy_offering_options_{{ $option_id }}_duration_hours"
                                    name="daytidy[options][{{ $option_id }}][scheduling][duration][hours]"
                                    title="{!! esc_attr__('Hours', 'daytidy') !!}"
                                    placeholder="{!! esc_attr__('Hours', 'daytidy') !!}"
                                    min="0"
                                    step="1"
                                    value="{!! esc_attr($duration_hours ?: '') !!}"
                                    class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-option-duration-hours"
                                >
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy_offering_options_{{ $option_id }}_duration_minutes">{{ esc_html__('Duration minutes', 'daytidy') }}</label>
                                <input
                                    type="number"
                                    id="daytidy_offering_options_{{ $option_id }}_duration_minutes"
                                    name="daytidy[options][{{ $option_id }}][scheduling][duration][minutes]"
                                    title="{!! esc_attr__('Minutes', 'daytidy') !!}"
                                    placeholder="{!! esc_attr__('Minutes', 'daytidy') !!}"
                                    min="0"
                                    step="1"
                                    value="{!! esc_attr($duration_minutes ?: '') !!}"
                                    class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-option-duration-minutes"
                                >
                            </div>
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Leave all fields blank to use the offering session duration.', 'daytidy') }}</p>
                        </div>
                    </div>
                    <div class="daytidy-row">
                        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            <label
                                class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                                for="daytidy_offering_options_{{ $option_id }}_buffer_before_minutes"
                            >{{ esc_html__('Buffer Before', 'daytidy') }}</label>
                            <input
                                type="number"
                                id="daytidy_offering_options_{{ $option_id }}_buffer_before_minutes"
                                name="daytidy[options][{{ $option_id }}][scheduling][buffer_before_minutes]"
                                title="{!! esc_attr__('Buffer before in minutes', 'daytidy') !!}"
                                placeholder="{!! esc_attr__('Minutes', 'daytidy') !!}"
                                min="0"
                                step="1"
                                value="{!! esc_attr($buffer_before_minutes ?: '') !!}"
                                class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-option-buffer-before"
                            >
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Reserved before the selected time.', 'daytidy') }}</p>
                        </div>
                        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            <label
                                class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                                for="daytidy_offering_options_{{ $option_id }}_buffer_after_minutes"
                            >{{ esc_html__('Buffer After', 'daytidy') }}</label>
                            <input
                                type="number"
                                id="daytidy_offering_options_{{ $option_id }}_buffer_after_minutes"
                                name="daytidy[options][{{ $option_id }}][scheduling][buffer_after_minutes]"
                                title="{!! esc_attr__('Buffer after in minutes', 'daytidy') !!}"
                                placeholder="{!! esc_attr__('Minutes', 'daytidy') !!}"
                                min="0"
                                step="1"
                                value="{!! esc_attr($buffer_after_minutes ?: '') !!}"
                                class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-option-buffer-after"
                            >
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Reserved after the selected time.', 'daytidy') }}</p>
                        </div>
                    </div>
                </section>
                <section class="daytidy-option-scheduling-section">
                    <div class="daytidy-option-scheduling-section-header">
                        <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Resource Assignment', 'daytidy') }}</h4>
                        <p class="description {{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Resources are staff, rooms, seats, tables, or equipment that can prevent double-booking.', 'daytidy') }}</p>
                    </div>
                    <div class="daytidy-row">
                        <div class="daytidy-col-5 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            <label
                                class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                                for="daytidy_offering_options_{{ $option_id }}_resource_selection_mode"
                            >{{ esc_html__('Assignment', 'daytidy') }}</label>
                            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                                id="daytidy_offering_options_{{ $option_id }}_resource_selection_mode"
                                name="daytidy[options][{{ $option_id }}][scheduling][resource_selection_mode]"
                                class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-option-resource-selection-mode"
                                autofocus
                            >
                                @foreach ($resource_selection_modes as $mode => $label)
                                    <option value="{!! esc_attr($mode) !!}" {{ selected($resource_selection_mode, $mode, false) }}>{!! esc_html($label) !!}</option>
                                @endforeach
                            </select>
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Choose whether DayTidy should ignore resources, auto-assign one, or let customers choose.', 'daytidy') }}</p>
                        </div>
                        <fieldset class="daytidy-col-7 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} daytidy-option-resource-group{{ $resource_dependent_class }}" data-daytidy-resource-assignment-dependent{!! $resource_dependent_attrs !!}>
                            <legend class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Eligible Resources', 'daytidy') }}</legend>
                            <div class="daytidy-option-resource-checkboxes">
                                @forelse ($resource_options as $resource)
                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-check-row" for="daytidy_offering_options_{{ $option_dom_id }}_eligible_resource_{{ $resource['id'] }}">
                                        <input class="daytidy-checkbox {{ \DayTidy\Html::get_daytidy_class('fields') }}"
                                            type="checkbox"
                                            id="daytidy_offering_options_{{ $option_dom_id }}_eligible_resource_{{ $resource['id'] }}"
                                            name="daytidy[options][{{ $option_id }}][scheduling][eligible_resource_ids][]"
                                            value="{!! esc_attr($resource['id']) !!}"
                                            {{ checked(in_array((int) $resource['id'], $eligible_resource_ids, true), true, false) }}
                                        >
                                        <span class="daytidy-option-resource-label">{{ esc_html($resource['label']) }}</span>
                                    </label>
                                @empty
                                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('No resources are available yet. Create resources first, or keep assignment set to no resource required.', 'daytidy') }}</p>
                                @endforelse
                            </div>
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Leave every box unchecked to allow any active resource in the enabled resource scopes.', 'daytidy') }}</p>
                        </fieldset>
                    </div>
                    <div class="daytidy-row{{ $resource_dependent_class }}" data-daytidy-resource-assignment-dependent{!! $resource_dependent_attrs !!}>
                        <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            <label
                                class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                                for="daytidy_offering_options_{{ $option_id }}_capacity_behavior"
                            >{{ esc_html__('Capacity Rule', 'daytidy') }}</label>
                            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                                id="daytidy_offering_options_{{ $option_id }}_capacity_behavior"
                                name="daytidy[options][{{ $option_id }}][scheduling][capacity_behavior]"
                                class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-option-capacity-behavior"
                            >
                                @foreach ($option_capacity_behaviors as $behavior => $label)
                                    <option value="{!! esc_attr($behavior) !!}" {{ selected($capacity_behavior, $behavior, false) }}>{!! esc_html($label) !!}</option>
                                @endforeach
                            </select>
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Use option count for ticket-like limits, resource capacity for staff/room/table limits, or require both when both limits must be respected.', 'daytidy') }}</p>
                        </div>
                    </div>
                </section>
            </div>
            @php
                $scheduling_modal_body = ob_get_clean();
            @endphp
            <div class="daytidy-option-scheduling-panel">
                <div class="daytidy-option-scheduling-panel-main">
                    <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Scheduling', 'daytidy') }}</h4>
                    <p
                        class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-option-scheduling-summary"
                        data-daytidy-option-scheduling-summary
                        data-daytidy-option-scheduling-modal="#{{ esc_attr($scheduling_modal_id) }}"
                    >{{ esc_html($scheduling_summary) }}</p>
                </div>
                <button
                    type="button"
                    class="wui-button wui-button--secondary daytidy-option-scheduling-modal-open"
                    data-wui-modal-open="#{{ esc_attr($scheduling_modal_id) }}"
                    aria-controls="{{ esc_attr($scheduling_modal_id) }}"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                >
                    <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--settings" aria-hidden="true"></span></span>
                    <span class="daytidy-option-configure-label">{{ esc_html__('Configure', 'daytidy') }}</span>
                </button>
            </div>
            {!! \Webilia\UI\Modal::render([
                'mount_to_body' => true,
                'close_label' => __('Close', 'daytidy'),
                'id' => $scheduling_modal_id,
                'title' => esc_html__('Scheduling Settings', 'daytidy'),
                'class' => 'daytidy-ui daytidy-option-scheduling-modal',
                'body_class' => 'daytidy-option-scheduling-modal-body',
                'size' => 'large',
                'body_html' => $scheduling_modal_body,
                'footer_html' => sprintf(
                    '<button type="button" class="wui-button" data-wui-modal-close>%s</button>',
                    esc_html__('Done', 'daytidy')
                ),
            ]) !!}
        </div>
        <div class="daytidy-row daytidy-option-sales-window-row">
            <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_sell_window_start_time"
                >{{ esc_html__('Start Sales', 'daytidy') }}</label>
                <div class="daytidy-gap-3 daytidy-flex daytidy-flex-content-between {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input
                        type="number"
                        id="daytidy_offering_options_{{ $option_id }}_sell_window_start_time"
                        name="daytidy[options][{{ $option_id }}][sell_window][start][time]"
                        title="{!! esc_attr__('Leave blank for unlimited selling window', 'daytidy') !!}"
                        min="0"
                        step="1"
                        placeholder="10"
                        value="{!! esc_attr(isset($option['sell_window'], $option['sell_window']['start']) ? \Webilia\WP\Helpers\Arr::ternary($option['sell_window']['start'], 'time', '') : '') !!}"
                        class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-flex-1"
                    >
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy_offering_options_{{ $option_id }}_sell_window_start_type">{{ esc_html__('Start sales period type', 'daytidy') }}</label>
                    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                        id="daytidy_offering_options_{{ $option_id }}_sell_window_start_type"
                        name="daytidy[options][{{ $option_id }}][sell_window][start][type]"
                        title="{{ esc_attr__('Period Type', 'daytidy') }}"
                        class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-flex-1"
                    >
                        <option value="days" {{ (isset($option['sell_window'], $option['sell_window']['start'], $option['sell_window']['start']['type']) and $option['sell_window']['start']['type'] === 'days') ? 'selected' : '' }}>{!! esc_html__('Day(s)', 'daytidy') !!}</option>
                        <option value="hours" {{ (isset($option['sell_window'], $option['sell_window']['start'], $option['sell_window']['start']['type']) and $option['sell_window']['start']['type'] === 'hours') ? 'selected' : '' }}>{!! esc_html__('Hour(s)', 'daytidy') !!}</option>
                        <option value="minutes" {{ (isset($option['sell_window'], $option['sell_window']['start'], $option['sell_window']['start']['type']) and $option['sell_window']['start']['type'] === 'minutes') ? 'selected' : '' }}>{!! esc_html__('Minute(s)', 'daytidy') !!}</option>
                    </select>
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy_offering_options_{{ $option_id }}_sell_window_start_pointer">{{ esc_html__('Start sales relative to offering', 'daytidy') }}</label>
                    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                        id="daytidy_offering_options_{{ $option_id }}_sell_window_start_pointer"
                        name="daytidy[options][{{ $option_id }}][sell_window][start][pointer]"
                        title="{{ esc_attr__('Before or After', 'daytidy') }}"
                        class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-flex-2"
                    >
                        <option value="before_start" {{ (isset($option['sell_window'], $option['sell_window']['start'], $option['sell_window']['start']['pointer']) and $option['sell_window']['start']['pointer'] === 'before_start') ? 'selected' : '' }}>{!! esc_html__('Before offering start', 'daytidy') !!}</option>
                        <option value="after_start" {{ (isset($option['sell_window'], $option['sell_window']['start'], $option['sell_window']['start']['pointer']) and $option['sell_window']['start']['pointer'] === 'after_start') ? 'selected' : '' }}>{!! esc_html__('After offering start', 'daytidy') !!}</option>
                    </select>
                </div>
            </div>
            <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label
                    class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-option-block"
                    for="daytidy_offering_options_{{ $option_id }}_sell_window_end_time"
                >{{ esc_html__('Stop Sales', 'daytidy') }}</label>
                <div class="daytidy-gap-3 daytidy-flex daytidy-flex-content-between {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input
                        type="number"
                        id="daytidy_offering_options_{{ $option_id }}_sell_window_end_time"
                        name="daytidy[options][{{ $option_id }}][sell_window][end][time]"
                        title="{!! esc_attr__('Leave blank for unlimited selling window', 'daytidy') !!}"
                        min="0"
                        step="1"
                        placeholder="2"
                        value="{!! esc_attr(isset($option['sell_window'], $option['sell_window']['end']) ? \Webilia\WP\Helpers\Arr::ternary($option['sell_window']['end'], 'time', '') : '') !!}"
                        class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-flex-1"
                    >
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy_offering_options_{{ $option_id }}_sell_window_end_type">{{ esc_html__('Stop sales period type', 'daytidy') }}</label>
                    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                        id="daytidy_offering_options_{{ $option_id }}_sell_window_end_type"
                        name="daytidy[options][{{ $option_id }}][sell_window][end][type]"
                        title="{{ esc_attr__('Period Type', 'daytidy') }}"
                        class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-flex-1"
                    >
                        <option value="days" {{ (isset($option['sell_window'], $option['sell_window']['end'], $option['sell_window']['end']['type']) and $option['sell_window']['end']['type'] === 'days') ? 'selected' : '' }}>{!! esc_html__('Day(s)', 'daytidy') !!}</option>
                        <option value="hours" {{ (isset($option['sell_window'], $option['sell_window']['end'], $option['sell_window']['end']['type']) and $option['sell_window']['end']['type'] === 'hours') ? 'selected' : '' }}>{!! esc_html__('Hour(s)', 'daytidy') !!}</option>
                        <option value="minutes" {{ (isset($option['sell_window'], $option['sell_window']['end'], $option['sell_window']['end']['type']) and $option['sell_window']['end']['type'] === 'minutes') ? 'selected' : '' }}>{!! esc_html__('Minute(s)', 'daytidy') !!}</option>
                    </select>
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy_offering_options_{{ $option_id }}_sell_window_end_pointer">{{ esc_html__('Stop sales relative to offering', 'daytidy') }}</label>
                    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                        id="daytidy_offering_options_{{ $option_id }}_sell_window_end_pointer"
                        name="daytidy[options][{{ $option_id }}][sell_window][end][pointer]"
                        title="{{ esc_attr__('Before or After', 'daytidy') }}"
                        class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-flex-2"
                    >
                        <option value="before_start" {{ (isset($option['sell_window'], $option['sell_window']['end'], $option['sell_window']['end']['pointer']) and $option['sell_window']['end']['pointer'] === 'before_start') ? 'selected' : '' }}>{!! esc_html__('Before offering start', 'daytidy') !!}</option>
                        <option value="after_start" {{ (isset($option['sell_window'], $option['sell_window']['end'], $option['sell_window']['end']['pointer']) and $option['sell_window']['end']['pointer'] === 'after_start') ? 'selected' : '' }}>{!! esc_html__('After offering start', 'daytidy') !!}</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
