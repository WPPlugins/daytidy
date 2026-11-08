<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-fe-ui daytidy-customer-portal daytidy-customer-portal-empty">
    <header class="daytidy-customer-portal-intro">
        <span class="daytidy-customer-portal-eyebrow">{{ esc_html__('Customer portal', 'daytidy') }}</span>
        <h1 class="daytidy-fe-title--xl">{{ esc_html__('My Bookings', 'daytidy') }}</h1>
        <p class="daytidy-fe-body-md">{{ esc_html__('Review upcoming and past bookings through your account.', 'daytidy') }}</p>
    </header>
    {!! \DayTidy\EmptyState::info(esc_html($message)) !!}
</div>
