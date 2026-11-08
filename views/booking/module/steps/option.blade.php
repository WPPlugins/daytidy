<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-session daytidy-form-stack">
    @php($offering_type = $offering->getType())
    <div class="daytidy-booking-step-intro">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">
            @if ($offering_type === \DayTidy\Data\OfferingTypes::APPOINTMENT)
                {{ esc_html__('Choose your services', 'daytidy') }}
            @elseif ($offering_type === \DayTidy\Data\OfferingTypes::SERVICE)
                {{ esc_html__('Choose your service', 'daytidy') }}
            @elseif ($offering_type === \DayTidy\Data\OfferingTypes::CLASS_TYPE)
                {{ esc_html__('Choose your pass', 'daytidy') }}
            @elseif ($offering_type === \DayTidy\Data\OfferingTypes::DINING)
                {{ esc_html__('Choose your table option', 'daytidy') }}
            @elseif ($offering_type === \DayTidy\Data\OfferingTypes::TOUR)
                {{ esc_html__('Choose your tickets', 'daytidy') }}
            @else
                {{ sprintf(esc_html__('Choose your %s', 'daytidy'), strtolower(wp_strip_all_tags($offering->getTypeLabel('option_plural')))) }}
            @endif
        </h2>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'fe') }}">{{ $booking->getBookingMethod() === \DayTidy\Data\BookingMethods::OPTION_SESSION && $offering->getType() === \DayTidy\Data\OfferingTypes::APPOINTMENT ? esc_html__('Schedule each service in the next step.', 'daytidy') : ($selection_summary !== '' ? esc_html($selection_summary) : esc_html__('Select the options you need.', 'daytidy')) }}</p>
    </div>
    {!! $booking->progress() !!}
    {!! $fields->errors($errors ?? []) !!}
    {!! $fields->options() !!}
    {!! $fields->submit([
        'title' => $booking->getBookingMethod() !== \DayTidy\Data\BookingMethods::OPTION_SESSION
            ? esc_html__('Continue to your details', 'daytidy')
            : ($offering_type === \DayTidy\Data\OfferingTypes::CUSTOM
                ? esc_html__('Continue to sessions', 'daytidy')
                : __('Continue to date & time', 'daytidy')),
        'step' => 'option',
        'next' => $available,
        'prev_title' => $booking->getBookingMethod() === \DayTidy\Data\BookingMethods::DATE_TIME_OPTION
            ? __('Back to date & time', 'daytidy')
            : esc_html__('Back to sessions', 'daytidy'),
    ]) !!}
</div>
