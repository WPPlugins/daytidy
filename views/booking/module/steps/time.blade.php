<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-time daytidy-form-stack">
    {!! $booking->progress() !!}
    {!! $fields->errors($errors ?? []) !!}
    {!! $fields->timeDropdown([
        'date' => $date
    ]) !!}

    {!! $fields->submit([
        'title' => esc_html__('Next', 'daytidy'),
        'step' => 'time',
    ]) !!}
</div>
