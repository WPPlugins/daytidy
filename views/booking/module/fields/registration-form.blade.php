<?php defined('ABSPATH') || exit; ?>

<section class="daytidy-booking-field-registration-form daytidy-form-stack">
    <h3 class="daytidy-heading-3 {{ \DayTidy\Html::get_daytidy_class('heading-3', 'fe') }}">{{ __('Registration Form', 'daytidy') }}</h3>
    {!! (new \DayTidy\Forms\Builder())->build([
        'context' => 'fe',
        'name' => 'daytidy[registration]',
        'id' => 'daytidy-booking-registration-' . $booking->getId(),
        'class' => 'daytidy-simple-form',
        'fields' => $fields,
        'errors' => $errors ?? [],
        'values' => $request && isset($request->registration) ? $request->registration : []
    ]) !!}
</section>
