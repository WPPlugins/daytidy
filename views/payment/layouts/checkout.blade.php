<?php defined('ABSPATH') || exit; ?>

@php
    $comment = trim($gateway->comment());
    $checkout_booking = $gateway->getBooking();
    $checkout_id = 'daytidy-pg-checkout-form-' . $gateway->key() . '-' . ($checkout_booking ? $checkout_booking->getId() : wp_generate_uuid4());
@endphp
<div class="wui daytidy-ui daytidy-pg-checkout-form wui-card wui-stack" id="{{ esc_attr($checkout_id) }}">
    @if ($comment)
        <div class="daytidy-pg-checkout-comment daytidy-body-md {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{!! $comment !!}</div>
    @endif

    <div class="daytidy-pg-checkout-actions daytidy-actions-bar {{ \DayTidy\Html::get_daytidy_class('actions-bar', 'fe') }}" data-daytidy-checkout-action>
        @yield('form')
    </div>
</div>
