<?php defined('ABSPATH') || exit; ?>

@php
    $post_id = (int) ($post_id ?? 0);
    $is_existing_offering = $post_id > 0 && get_post_status($post_id) !== 'auto-draft';
    $stored_type = array_key_exists('daytidy_offering_type', $data)
        ? \DayTidy\Data\OfferingTypes::normalize((string) $data['daytidy_offering_type'])
        : ($is_existing_offering ? \DayTidy\Data\OfferingTypes::DEFAULT : null);
    $provided_type = isset($type) ? \DayTidy\Data\OfferingTypes::normalize((string) $type) : null;
    $included_type = $provided_type ?: $stored_type;
    $options = \DayTidy\Verticals\Registry::enabledOptions(null, $included_type);
    $type = (string) ($provided_type ?: ($stored_type ?: (array_key_first($options) ?: \DayTidy\Data\OfferingTypes::DEFAULT)));
    $id = (string) ($id ?? 'daytidy-offering-type');
    $class = trim('daytidy-offering-type-context ' . (string) ($class ?? ''));
    $is_backend_selector = strpos($class, 'daytidy-offering-type-context-backend') !== false;
    $labels = \DayTidy\Data\OfferingTypes::allLabels();
@endphp

<div
    class="{{ esc_attr($class) }} {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}"
    data-daytidy-offering-type-context
    data-daytidy-offering-type="{{ esc_attr($type) }}"
>
    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-offering-type-label" for="{{ esc_attr($id) }}">{{ esc_html__('Offering Type', 'daytidy') }}</label>
    @if ($is_backend_selector)
        <span class="daytidy-offering-type-select-wrapper daytidy-decorated-select daytidy-decorated-select--emphasis">
    @endif
    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
        id="{{ esc_attr($id) }}"
        name="daytidy[offering_type]"
        class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-offering-type-select"
        data-daytidy-offering-type-select
        data-daytidy-offering-type-labels="{!! esc_attr(wp_json_encode($labels)) !!}"
    >
        @foreach ($options as $value => $label)
            <option value="{!! esc_attr($value) !!}" {{ $type === $value ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
        @endforeach
    </select>
    @if ($is_backend_selector)
        <span class="daytidy-offering-type-indicator daytidy-decorated-select__indicator" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s"></span></span></span>
        </span>
    @endif
</div>
