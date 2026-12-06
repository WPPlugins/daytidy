<?php defined('ABSPATH') || exit; ?>

<section class="daytidy-booking-field-booking-form daytidy-form-stack">
    {!! (new \DayTidy\Forms\Builder())->build([
        'context' => 'fe',
        'name' => 'daytidy[form]',
        'id' => 'daytidy-booking-form-' . $booking->getId(),
        'class' => 'daytidy-simple-form',
        'fields' => $fields,
        'errors' => $errors ?? [],
        'values' => $request && isset($request->form) ? $request->form : []
    ]) !!}
</section>
