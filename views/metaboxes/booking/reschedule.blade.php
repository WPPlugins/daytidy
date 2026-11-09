<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-booking-reschedule daytidy-booking-reschedule-panel daytidy-form-stack"
    data-daytidy-booking-reschedule
    data-preview-action="{{ esc_attr($preview_action) }}"
    data-save-action="{{ esc_attr($save_action) }}"
    data-nonce="{{ esc_attr($nonce) }}"
>
    <input type="hidden" name="daytidy_reschedule[booking_id]" value="{!! esc_attr($booking_id) !!}">

    <div class="daytidy-booking-reschedule-message" data-daytidy-booking-reschedule-message role="status" aria-live="polite"></div>

    <div class="daytidy-booking-reschedule-content" data-daytidy-booking-reschedule-content>
        {!! $content !!}
    </div>
</div>
