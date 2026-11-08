<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-fe-ui daytidy-customer-portal daytidy-customer-portal-guest">
    <header class="daytidy-customer-portal-intro">
        <span class="daytidy-customer-portal-eyebrow">{{ esc_html__('Customer portal', 'daytidy') }}</span>
        <h1 class="daytidy-fe-title--xl">{{ esc_html__('My Bookings', 'daytidy') }}</h1>
        <p class="daytidy-fe-body-md">{{ esc_html__('Review upcoming and past bookings through your account.', 'daytidy') }}</p>
    </header>
    @php
        // translators: %s: Link to the WordPress login page.
        $guest_message = sprintf(
            esc_html__('%s to view your bookings, or use the secure booking link from your confirmation email.', 'daytidy'),
            '<a class="daytidy-customer-portal-login-link" href="' . esc_url(wp_login_url()) . '">' . esc_html__('Log in', 'daytidy') . '</a>'
        );
    @endphp
    {!! \Webilia\UI\Notice::render(['tone' => $tone ?? 'info', 'message_html' => wp_kses_post(isset($message) ? esc_html($message) : $guest_message), 'dismissible' => true, 'dismiss_label' => esc_html__('Dismiss notice', 'daytidy')]) !!}
</div>
