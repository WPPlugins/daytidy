<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-options daytidy-form-stack">
    @php($option_plural_label = $labels['option_plural'] ?? esc_html__('Options', 'daytidy'))
    @php($option_singular_label = $labels['option'] ?? esc_html__('Option', 'daytidy'))
    @php($show_availability_count = $booking->getBookingMethod() !== \DayTidy\Data\BookingMethods::OPTION_SESSION)
    @php($selected_count = 0)
    @php($selected_total = 0)
    @php($price_format = str_replace('0.00', '{amount}', $price->setAmount(0)->render()))

    <ul class="daytidy-ul daytidy-list daytidy-booking-options-list {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}"
        data-daytidy-price-format="{{ esc_attr($price_format) }}">
        @foreach ($options as $option)
        @php($option_availability = $availability[$option->id()] ?? null)
        @php($is_option_available = is_array($option_availability) ? (bool) $option_availability['available'] : $option->isAvailable())
        @php($option_remaining = is_array($option_availability) ? absint($option_availability['remaining']) : $option->remaining())
        @php($option_min_allowed = is_array($option_availability) ? min($option->minToBuy(), $option_remaining) : $option->minAllowed())
        @php($option_max_allowed = is_array($option_availability) ? ($option->hasMaxToBuy() ? min($option->maxToBuy(), $option_remaining) : $option_remaining) : $option->maxAllowed())
        @php($selected_quantity = $is_option_available ? ($request && isset($request->options[$option->id()]) ? max(0, (int) $request->options[$option->id()]) : (count($options) > 1 ? 0 : 1)) : 0)
        @if ($selected_quantity > 0)
            @php($selected_quantity = max(0, min($option_max_allowed, max($option_min_allowed, $selected_quantity))))
        @endif
        @php($selected_count += $selected_quantity)
        @php($selected_total += $selected_quantity * $option->price())
        <li class="daytidy-list-row daytidy-booking-option{{ $is_option_available ? '' : ' daytidy-booking-option--unavailable' }} {{ \DayTidy\Html::get_daytidy_class('list-row', 'fe') }}"
            data-daytidy-option-price="{{ esc_attr($option->price()) }}">
            <div class="daytidy-list-row-primary {{ \DayTidy\Html::get_daytidy_class('list-row-primary', 'fe') }}">
                <div class="daytidy-booking-option-details">
                    <strong class="daytidy-booking-option-title">{{ $option->title() }}</strong>
                    @if (!$is_option_available)
                        <span class="daytidy-booking-option-unavailable">{{ wp_strip_all_tags(is_array($option_availability) ? $option_availability['message'] : $option->getUnavailableMessage()) }}</span>
                    @elseif ($show_availability_count && $option_remaining > 0)
                        <span class="daytidy-booking-option-availability">{{ sprintf(esc_html__('Available %1$s: %2$d', 'daytidy'), strtolower(wp_strip_all_tags($option_plural_label)), $option_remaining) }}</span>
                    @endif
                </div>
                <span class="daytidy-booking-option-price">{{ $price->setAmount($option->price())->render() }}</span>
            </div>
            @if ($is_option_available)
            <div class="daytidy-field-control daytidy-booking-option-quantity">
                {!! \DayTidy\Html::with_daytidy_context('fe', static function() use ($booking, $option, $selected_quantity, $option_min_allowed, $option_max_allowed)
                {
                    return \DayTidy\Form::spinner([
                        'name' => 'daytidy[options][' . $option->id() . ']',
                        'id' => 'daytidy-service-quantity-' . $booking->getId() . '-' . $option->id(),
                        'value' => $selected_quantity,
                        'min' => 0,
                        'max' => $option_max_allowed,
                        'step' => 1,
                        'editable' => false,
                        'label' => sprintf(__('Quantity for %s', 'daytidy'), $option->title()),
                        'decrease_label' => sprintf(__('Decrease quantity for %s', 'daytidy'), $option->title()),
                        'increase_label' => sprintf(__('Increase quantity for %s', 'daytidy'), $option->title()),
                        'attributes' => ['data-daytidy-booking-quantity' => '1', 'data-min-selected' => $option_min_allowed],
                    ]);
                }) !!}
            </div>
            @endif
        </li>
        @endforeach
    </ul>
    <div class="daytidy-booking-actions-footer">
        <p class="daytidy-booking-options-summary {{ \DayTidy\Html::get_daytidy_class('description--xs', 'fe') }}" aria-live="polite">
            <span class="daytidy-booking-options-selected-count" data-daytidy-selected-count>{{ $selected_count }}</span>
            <span class="daytidy-booking-options-selected-label" data-daytidy-option-label-singular="{{ esc_attr($option_singular_label) }}"
                data-daytidy-option-label-plural="{{ esc_attr($option_plural_label) }}">{{ $selected_count === 1 ? $option_singular_label : $option_plural_label }}</span>
            <span class="daytidy-booking-options-summary-separator" aria-hidden="true">·</span>
            {{ esc_html__('Total', 'daytidy') }}
            <strong class="daytidy-booking-options-selected-total" data-daytidy-selected-total>{{ $price->setAmount($selected_total)->render() }}</strong>
            @if (!$show_availability_count && !$booking->usesAppointments())
                <span class="daytidy-booking-options-per-session">{{ esc_html__('per session', 'daytidy') }}</span>
            @endif
        </p>
        {!! $footer ?? '' !!}
    </div>
</div>
