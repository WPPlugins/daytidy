<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-time daytidy-booking-step-layout daytidy-form-stack">
    {!! $booking->progress() !!}
    <div class="daytidy-booking-step-content daytidy-form-stack">
        {!! $fields->errors($errors ?? []) !!}
        {!! $fields->timeDropdown([
            'date' => $date
        ]) !!}

        {!! $fields->submit([
            'step' => 'time',
        ]) !!}
    </div>
</div>
