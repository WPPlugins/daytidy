<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-session daytidy-booking-step-layout daytidy-form-stack">
    {!! $booking->progress() !!}
    <div class="daytidy-booking-step-content daytidy-form-stack">
        @php($offering_type = $offering->getType())
        <div class="daytidy-booking-step-intro">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{{ $offering_type === \DayTidy\Data\OfferingTypes::TOUR ? esc_html__('Choose your departure', 'daytidy') : esc_html__('Choose your sessions', 'daytidy') }}</h2>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'fe') }}">{{ $booking->usesAppointments() ? esc_html__('Choose a time for each appointment, or use a scheduling shortcut for the whole booking.', 'daytidy') : ($option_session ? esc_html__('Select one or more visits for each chosen option.', 'daytidy') : esc_html__('Select one or more visits.', 'daytidy')) }}</p>
        </div>
        {!! $fields->errors($errors ?? []) !!}
        @if ($booking->usesAppointments())
            {!! $fields->appointments() !!}
        @elseif ($option_session ?? false)
            @foreach ($booking->getOptions() as $option_id => $quantity)
                @php($option = $offering->getOptions()->get((int) $option_id))
                @continue(!$option || absint($quantity) <= 0)
                <fieldset class="daytidy-form-stack">
                    <legend>{{ $option->title() }}</legend>
                    {!! $fields->schedulePicker([
                        'selected' => $booking->sessionsForOption((int) $option_id),
                        'multiple' => true,
                        'input_name' => 'daytidy[option_sessions][' . (int) $option_id . '][]',
                        'session_options' => [(int) $option_id => (int) $quantity],
                    ]) !!}
                </fieldset>
            @endforeach
        @else
            {!! $fields->schedulePicker(['multiple' => $multiple]) !!}
        @endif
        {!! $fields->submit([
            'step' => 'session',
        ]) !!}
    </div>
</div>
