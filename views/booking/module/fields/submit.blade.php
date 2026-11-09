<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-hidden">
    <input type="hidden" name="action" value="daytidy-booking">
    <input type="hidden" name="daytidy[step]" value="{!! esc_attr($step) !!}">
    <input type="hidden" name="daytidy[json]" value="{!! esc_attr($booking) !!}">
    {!! wp_nonce_field('daytidy-booking') !!}

    <div class="daytidy-booking-next-prev-buttons daytidy-actions-bar {{ \DayTidy\Html::get_daytidy_class('actions-bar', 'fe') }}">
        @if ($booking->getPreviousStep($step))
            <button type="button" class="wui-button {{ \DayTidy\Html::get_daytidy_class(['button', 'button--secondary'], 'fe') }} daytidy-booking-prev" name="prev">{{ $prev_title }}</button>
        @endif
        @if ($next)
            <button type="submit" class="wui-button {{ \DayTidy\Html::get_daytidy_class('button', 'fe') }} daytidy-booking-next" name="next">{{ $title }}</button>
        @endif
    </div>
</div>
