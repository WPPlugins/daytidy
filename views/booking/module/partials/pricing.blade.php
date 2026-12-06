<?php defined('ABSPATH') || exit; ?>

@php
    if (!empty($deposit_terms)) {
        $to_amount = static fn (int $minor): float => \DayTidy\Booking\DepositPolicy::amount($minor, $deposit_terms['currency']);
        $totals = [
            [__('Booking total', 'daytidy'), $to_amount($deposit_terms['total'])],
            [__('Balance after payment', 'daytidy'), $to_amount($deposit_terms['total'] - $deposit_terms['upfront'])],
            [__('Due now', 'daytidy'), $to_amount($deposit_terms['upfront'])],
        ];
    } else {
        $totals = [
            [__('Total Price', 'daytidy'), $pricing['total']],
            [__('Payable', 'daytidy'), $pricing['payable']],
        ];
    }
@endphp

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
            @foreach ($totals as [$label, $amount])
                <li class="daytidy-booking-pricing-total">
                    <div class="daytidy-booking-pricing-title">{{ $label }}</div>
                    <div class="daytidy-booking-pricing-amount">{{ $price->setAmount($amount)->render() }}</div>
                </li>
            @endforeach
        </ul>
    </div>
</div>
