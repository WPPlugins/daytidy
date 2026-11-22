<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-payment daytidy-booking-step-layout daytidy-form-stack">
    {!! $booking->progress() !!}
    <div class="daytidy-booking-step-content daytidy-form-stack">
        <div class="daytidy-booking-step-intro">
            @if ($booking->getPricing()['payable'] == 0)
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{{ $free->name() }}</h2>
                @if (empty($appointment_summary))
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'fe') }}">{{ $selection_summary !== '' ? esc_html($selection_summary) : esc_html__('Confirm your free reservation.', 'daytidy') }}</p>
                @endif
            @else
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{{ esc_html__('Checkout', 'daytidy') }}</h2>
                @if (empty($appointment_summary))
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'fe') }}">{{ $selection_summary !== '' ? esc_html($selection_summary) : esc_html__('Review your total and choose how to pay.', 'daytidy') }}</p>
                @endif
            @endif
        </div>
        @include('booking.module.partials.appointment-summary', ['context' => 'fe'])
        @if ($coupon_enabled && ($pricing['payable'] != 0 || $applied_coupon !== ''))
            @include('booking.module.fields.coupon')
        @endif
        @if ($booking->getPricing()['payable'] != 0)
            <ul class="daytidy-ul daytidy-list daytidy-booking-gateways-list {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
                @foreach ($gateways as $gateway)
                    <li class="daytidy-list-row {{ \DayTidy\Html::get_daytidy_class('list-row', 'fe') }}" data-gateway="{{ $gateway->key() }}">
                        <label class="wui-choice daytidy-booking-gateway-label">
                            <input type="radio" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}" name="daytidy[gateway]" value="{!! esc_attr($gateway->key()) !!}" {{ $loop->iteration === 1 ? 'checked' : '' }}>
                            <span class="daytidy-booking-gateway-name">{{ $gateway->name() }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($booking->getPricing()['payable'] == 0)
            {!! $steps->checkout($free) !!}
        @else
            <div class="daytidy-booking-pricing-wrapper">
                @include('booking.module.partials.pricing', ['pricing' => $pricing, 'price' => $price])
            </div>
            <ul class="daytidy-ul daytidy-booking-gateways-checkout-forms">
                @foreach ($gateways as $gateway)
                    <li class="{{ $loop->iteration === 1 ? '' : 'daytidy-is-hidden' }}" id="daytidy-booking-gateways-checkout-forms-{{ $gateway->key() }}">
                        <div>{!! $steps->checkout($gateway) !!}</div>
                    </li>
                @endforeach
            </ul>
        @endif
        {!! $fields->submit([
            'step' => 'payment',
            'next' => false,
        ]) !!}
    </div>
</div>
