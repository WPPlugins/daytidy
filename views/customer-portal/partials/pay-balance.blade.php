<?php defined('ABSPATH') || exit; ?>

<section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-management-panel">
    <h2 class="daytidy-fe-title">{{ esc_html__('Payment', 'daytidy') }}</h2>
    <form class="daytidy-form-stack" method="post" action="{{ esc_url(admin_url('admin-post.php')) }}">
        <input type="hidden" name="action" value="{{ \DayTidy\Modules\Booking\Core\InstallmentActions::PAY }}">
        <input type="hidden" name="booking" value="{{ $booking_id }}">
        <input type="hidden" name="token" value="{{ $token }}">
        @php(wp_nonce_field(\DayTidy\Modules\Booking\Core\InstallmentActions::PAY . $booking_id))
        <button type="submit" class="wui-button daytidy-customer-portal-sidebar-button">{{ \DayTidy\Booking\CheckoutReservation::hasCheckoutHold($booking_id) ? __('Pay booking deposit', 'daytidy') : __('Pay outstanding balance', 'daytidy') }}</button>
    </form>
</section>
