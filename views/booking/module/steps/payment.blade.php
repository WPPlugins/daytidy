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
        @if (!empty($deposit['invalid']))
            {!! \Webilia\UI\Notice::render(['tone' => 'danger', 'message' => __('The deposit is unavailable in the current offering currency.', 'daytidy')]) !!}
        @elseif (!empty($deposit))
            <input type="hidden" name="daytidy[deposit_quote]" value="{{ \DayTidy\Booking\DepositPayments::quoteKey($deposit) }}">
            <input type="hidden" name="daytidy[deposit_checkout_key]" value="{{ bin2hex(random_bytes(16)) }}">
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
            @php($pricing_by_gateway = !empty($deposit['upfront']) && !empty($gateways))
            @if (!$pricing_by_gateway)
                <div class="daytidy-booking-pricing-wrapper">
                    @include('booking.module.partials.pricing')
                </div>
            @endif
            <ul class="daytidy-ul daytidy-booking-gateways-checkout-forms">
                @foreach ($gateways as $gateway)
                    @php($gateway_deposit = $pricing_by_gateway && $gateway instanceof \DayTidy\Interfaces\PaymentGateway\Installments ? $deposit : [])
                    <li class="daytidy-form-stack{{ $loop->first ? '' : ' daytidy-is-hidden' }}" data-daytidy-booking-gateway-form="{{ esc_attr($gateway->key()) }}">
                        @if ($pricing_by_gateway)
                            <div class="daytidy-booking-pricing-wrapper">
                                @include('booking.module.partials.pricing', ['deposit_terms' => $gateway_deposit])
                            </div>
                        @endif
                        @if ($gateway_deposit)
                            <div class="daytidy-pg-checkout-actions daytidy-actions-bar {{ \DayTidy\Html::get_daytidy_class('actions-bar', 'fe') }}" data-daytidy-checkout-action>
                                <button type="submit" class="wui-button {{ \DayTidy\Html::get_daytidy_class('button', 'fe') }}">{{ esc_html__('Continue to payment', 'daytidy') }}</button>
                            </div>
                        @else
                            <div>{!! $steps->checkout($gateway) !!}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="daytidy-booking-actions-footer daytidy-booking-actions-footer--payment">
            {!! $fields->submit([
                'step' => 'payment',
                'next' => false,
            ]) !!}
            <div class="daytidy-booking-payment-actions" data-daytidy-booking-payment-actions></div>
        </div>
    </div>
</div>
