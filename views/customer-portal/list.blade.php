<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-fe-ui daytidy-customer-portal daytidy-customer-portal-list">
    <header class="daytidy-customer-portal-intro">
        <h1 class="daytidy-fe-title--xl">{{ esc_html__('My Bookings', 'daytidy') }}</h1>
        <p class="daytidy-fe-body-md">{{ esc_html__('Review upcoming and past bookings through your account.', 'daytidy') }}</p>
    </header>

    <ul class="daytidy-list daytidy-customer-portal-bookings {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
        @foreach ($items as $item)
            <li class="daytidy-customer-portal-booking">
                <div class="daytidy-customer-portal-booking-copy">
                    <div class="daytidy-customer-portal-booking-heading">
                        <h2 class="daytidy-fe-title--lg">{!! esc_html($item['title']) !!}</h2>
                        <div class="daytidy-customer-portal-statuses">
                            {!! wp_kses_post($item['booking_badge']) !!}
                            {!! wp_kses_post($item['payment_badge']) !!}
                        </div>
                    </div>
                    @if ($item['date'])
                        <p class="daytidy-fe-body-sm daytidy-customer-portal-booking-date">{{ esc_html($item['date']) }}</p>
                    @endif
                </div>
                <a class="wui-button wui-button--neutral daytidy-customer-portal-booking-action" href="{{ esc_url($item['url']) }}">{{ esc_html__('View details', 'daytidy') }}</a>
            </li>
        @endforeach
    </ul>
</div>
