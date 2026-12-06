<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-form daytidy-booking-step-layout daytidy-form-stack">
    {!! $booking->progress() !!}
    <div class="daytidy-booking-step-content daytidy-form-stack">
        <div class="daytidy-booking-step-intro">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{{ esc_html__('Your booking details', 'daytidy') }}</h2>
            @if (empty($appointment_summary))
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'fe') }}">{{ $selection_summary !== '' ? esc_html($selection_summary) : esc_html__('Enter your contact information to complete the booking.', 'daytidy') }}</p>
            @endif
        </div>
        @include('booking.module.partials.appointment-summary', ['context' => 'fe'])
        {!! $fields->resources($errors['resources'] ?? []) !!}
        {!! $fields->bookingForm($errors['form'] ?? []) !!}
        {!! $fields->participantsForm($errors['participant'] ?? []) !!}
        {!! $fields->registrationForm($errors['registration'] ?? []) !!}
        <div class="daytidy-booking-actions-footer">
            @php($selected_count = array_sum($booking->getOptions()))
            @php($session_count = count($booking->getAllSessions()))
            @php($selection_label = strtolower(wp_strip_all_tags($offering->getTypeLabel($selected_count === 1 ? 'option' : 'option_plural'))))
            @if ($selected_count || $session_count)
                <div class="daytidy-booking-form-summary">
                    <span class="daytidy-booking-form-summary-selection">{{ $selected_count ? sprintf(esc_html__('%1$d selected %2$s', 'daytidy'), $selected_count, esc_html($selection_label)) : sprintf(_n('%d selected session', '%d selected sessions', $session_count, 'daytidy'), $session_count) }}</span>
                    <span class="daytidy-booking-form-summary-total">{{ esc_html__('Total', 'daytidy') }} {{ $price->setAmount($pricing['total'])->render() }}</span>
                </div>
            @endif
            {!! $fields->submit([
                'title' => $pricing['payable'] > 0 && apply_filters('DayTidy/F__DayTidy/Woo__enabled/enabled', false)
                    ? esc_html__('Add to Cart', 'daytidy')
                    : null,
                'step' => 'form',
            ]) !!}
        </div>
    </div>
</div>
