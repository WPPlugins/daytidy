<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-date daytidy-form-stack">
    @php($offering_type = $offering->getType())
    <div class="daytidy-booking-step-intro">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{{ $offering_type === \DayTidy\Data\OfferingTypes::TOUR ? esc_html__('Choose your departure', 'daytidy') : ($offering_type === \DayTidy\Data\OfferingTypes::DINING ? esc_html__('Choose your reservation time', 'daytidy') : esc_html__('Choose your date and time', 'daytidy')) }}</h2>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'fe') }}">{{ $offering_type === \DayTidy\Data\OfferingTypes::TOUR ? esc_html__('Select a departure before adding guests.', 'daytidy') : esc_html__('Select an available time for your booking.', 'daytidy') }}</p>
    </div>
    {!! $booking->progress() !!}
    {!! $fields->errors($errors ?? []) !!}
    {!! $fields->schedulePicker([
        'multiple' => false,
        'input_name' => '',
        'date_name' => 'daytidy[date]',
        'time_name' => 'daytidy[time]',
        'selected_date' => $booking->getDate(),
        'selected_time' => $booking->getTime(),
    ]) !!}

    {!! $fields->submit([
        'title' => $offering_type === \DayTidy\Data\OfferingTypes::TOUR ? esc_html__('Continue to tickets', 'daytidy') : ($offering_type === \DayTidy\Data\OfferingTypes::DINING ? esc_html__('Continue to table options', 'daytidy') : esc_html__('Continue to options', 'daytidy')),
        'step' => 'date',
    ]) !!}
</div>
