<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-pricing">
    <div>
        <ul class="daytidy-ul">
            @foreach ($pricing['rows'] as $row)
            <li class="daytidy-booking-pricing-rows-{{ $row['type'] }}">
                <div class="daytidy-booking-pricing-title">{{ $row['title'] }}</div>
                <div class="daytidy-booking-pricing-amount">{{ $price->setAmount($row['amount'])->render() }}</div>
            </li>
            @endforeach
        </ul>
    </div>
    <div>
        <ul class="daytidy-ul">
            <li class="daytidy-booking-pricing-total">
                <div class="daytidy-booking-pricing-title">{{ esc_html__('Total Price', 'daytidy') }}</div>
                <div class="daytidy-booking-pricing-amount">{{ $price->setAmount($pricing['total'])->render() }}</div>
            </li>
            <li class="daytidy-booking-pricing-total">
                <div class="daytidy-booking-pricing-title">{{ esc_html__('Payable', 'daytidy') }}</div>
                <div class="daytidy-booking-pricing-amount">{{ $price->setAmount($pricing['payable'])->render() }}</div>
            </li>
        </ul>
    </div>
</div>
