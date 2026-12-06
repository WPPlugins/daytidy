<?php defined('ABSPATH') || exit; ?>

@php
    $currency = $payment_summary['currency'];
    $step = \DayTidy\Render\Price::decimals($currency) === 0 ? '1' : '0.01';
    /* translators: %s: booking currency code. */
    $amount_label = sprintf(__('Amount (%s)', 'daytidy'), $currency);
    $display_amount = static function (int $minor) use ($currency): string {
        return \DayTidy\Render\Price::value(\DayTidy\Booking\DepositPolicy::amount($minor, $currency), $currency);
    };
    $payment_rows = [
        'booking_total' => __('Booking total', 'daytidy'),
        'deposit_due' => __('Deposit', 'daytidy'),
        'amount_paid' => __('Payments received', 'daytidy'),
        'amount_refunded' => __('Refunded', 'daytidy'),
        'outstanding_balance' => __('Outstanding balance', 'daytidy'),
    ];
    $gateways = \DayTidy\Data\Gateways::all();
    $payment_options = [];
    foreach ($payment_summary['payments'] as $payment_id => $payment) {
        if ($payment['remaining'] <= 0 || $payment['refund_requires_review']) continue;
        if ($payment['gateway'] !== 'offline' && !apply_filters('DayTidy/F__DayTidy/Booking/Refund__charge/enabled', false, $booking->id(), $payment)) continue;
        $gateway = $gateways[$payment['gateway']] ?? null;
        $name = $payment['gateway'] === 'offline' ? __('Offline payment', 'daytidy') : ($gateway ? $gateway->name() : $payment['gateway']);
        $payment_options[$payment_id] = sprintf('%s %s · #%d · %s', $display_amount($payment['remaining']), $currency, $payment_id, $name);
    }
@endphp
<section class="daytidy-booking-status-fields" aria-labelledby="daytidy-installment-summary">
    <h3 id="daytidy-installment-summary" class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }}">{{ esc_html__('Payment summary', 'daytidy') }}</h3>
    <dl class="daytidy-surface daytidy-surface--compact">
        <div class="daytidy-info-row-compact {{ \DayTidy\Html::get_daytidy_class('info-row-compact', 'admin') }}">
            <dt>{{ esc_html__('Payment Status', 'daytidy') }}</dt>
            <dd>{!! wp_kses_post($booking->paymentBadge()) !!}</dd>
        </div>
        @foreach ($payment_rows as $key => $label)
            <div class="daytidy-info-row-compact {{ \DayTidy\Html::get_daytidy_class('info-row-compact', 'admin') }}{{ $loop->last ? ' daytidy-info-row-compact--bold' : '' }}">
                <dt>{{ $label }}</dt>
                <dd>{{ $display_amount($payment_summary[$key]) }} {{ $currency }}</dd>
            </div>
        @endforeach
    </dl>
    @if ($payment_summary['attempt_requires_review'])
        {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message' => __('Payment verification stopped because the gateway is unavailable. Restore the gateway and check this payment before collecting the balance again.', 'daytidy')]) !!}
        <div class="daytidy-cluster">
            <button form="daytidy-installment-management" class="wui-button wui-button--neutral" type="submit" name="operation" value="review_attempt">{{ esc_html__('Check payment', 'daytidy') }}</button>
        </div>
    @elseif ($payment_summary['requires_review'])
        {!! \Webilia\UI\Notice::render(['tone' => 'danger', 'message' => __('This booking has a late or mismatched gateway payment. Check the payment history before reconciling it.', 'daytidy')]) !!}
    @endif
    @if ($payment_summary['refund_requires_review'])
        {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message' => __('A refund needs manual verification with its payment provider. Check the payment history for the original payment reference and refund request before refunding that payment again.', 'daytidy')]) !!}
    @endif
    @if ($payment_summary['outstanding_balance'] > 0 && !$payment_summary['requires_review'] && !\DayTidy\Booking\CheckoutReservation::hasCheckoutHold($booking->id()))
        <section class="daytidy-form-stack" aria-labelledby="daytidy-offline-payment-heading">
            <h4 id="daytidy-offline-payment-heading" class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }}">{{ esc_html__('Offline payment', 'daytidy') }}</h4>
            <div class="daytidy-booking-status-field">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-offline-installment">{{ $amount_label }}</label>
                {!! \DayTidy\Forms\Fields\Number::html([
                    'id' => 'daytidy-offline-installment',
                    'name' => 'offline_amount',
                    'attributes' => [
                        'form' => 'daytidy-installment-management',
                        'min' => $step,
                        'max' => $display_amount($payment_summary['outstanding_balance']),
                        'step' => $step,
                    ],
                ]) !!}
            </div>
            <div class="daytidy-cluster">
                <button form="daytidy-installment-management" class="wui-button wui-button--neutral" type="submit" name="operation" value="offline">{{ esc_html__('Record offline payment', 'daytidy') }}</button>
            </div>
        </section>
    @endif
    @if ($payment_options)
        <section class="daytidy-form-stack" aria-labelledby="daytidy-installment-refund-heading">
            <h4 id="daytidy-installment-refund-heading" class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }}">{{ esc_html__('Refund a payment', 'daytidy') }}</h4>
            <div class="daytidy-booking-status-field">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-installment-refund-payment">{{ esc_html__('Payment to refund', 'daytidy') }}</label>
                {!! \DayTidy\Forms\Fields\Dropdown::html([
                    'id' => 'daytidy-installment-refund-payment',
                    'name' => 'payment_id',
                    'options' => $payment_options,
                    'attributes' => ['form' => 'daytidy-installment-management'],
                ]) !!}
            </div>
            <div class="daytidy-booking-status-field">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-installment-refund-amount">{{ $amount_label }}</label>
                {!! \DayTidy\Forms\Fields\Number::html([
                    'id' => 'daytidy-installment-refund-amount',
                    'name' => 'refund_amount',
                    'attributes' => ['form' => 'daytidy-installment-management', 'min' => $step, 'step' => $step],
                ]) !!}
            </div>
            <div class="daytidy-cluster">
                <button form="daytidy-installment-management" class="wui-button wui-button--neutral" type="submit" name="operation" value="refund">{{ esc_html__('Refund selected payment', 'daytidy') }}</button>
            </div>
        </section>
    @endif
</section>
