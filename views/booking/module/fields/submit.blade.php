<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-hidden daytidy-booking-navigation">
    <input type="hidden" name="action" value="daytidy-booking">
    <input type="hidden" name="daytidy[step]" value="{!! esc_attr($step) !!}">
    <input type="hidden" name="daytidy[json]" value="{!! esc_attr($booking) !!}">
    {!! wp_nonce_field('daytidy-booking') !!}

    <div class="daytidy-booking-next-prev-buttons daytidy-actions-bar {{ \DayTidy\Html::get_daytidy_class('actions-bar', 'fe') }}">
        @if ($previous_step !== '')
            <button type="button" class="wui-button {{ \DayTidy\Html::get_daytidy_class(['button', 'button--secondary'], 'fe') }} daytidy-booking-prev" name="prev">
                <span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', 'fe') }} wui-icon--move-left daytidy-dir-flip"></span></span>
                <span>{!! esc_html($prev_title) !!}</span>
            </button>
        @endif
        @if ($next)
            <button type="submit" class="wui-button {{ \DayTidy\Html::get_daytidy_class('button', 'fe') }} daytidy-booking-next" name="next">
                <span>{!! esc_html($title) !!}</span>
                <span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', 'fe') }} wui-icon--right-arrow daytidy-dir-flip"></span></span>
            </button>
        @endif
    </div>
</div>
