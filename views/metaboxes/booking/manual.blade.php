<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-manual-booking wui-card wui-stack"
    data-daytidy-controller="manual-booking"
    data-preview-action="daytidy-manual-booking-preview"
    data-create-action="daytidy-manual-booking-create"
    data-nonce="{{ esc_attr($nonce) }}"
>
    <input type="hidden" name="daytidy_manual[id]" value="{!! esc_attr($draft_id) !!}">

    <div class="daytidy-form-stack">
        <div class="daytidy-field-row">
            <div class="daytidy-field-control">
                <h3 class="screen-reader-text">{{ esc_html__('Manual Booking', 'daytidy') }}</h3>
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} daytidy-manual-booking-search-label" for="daytidy-manual-booking-offering">{{ esc_html__('Search Offering', 'daytidy') }}</label>
                {!! $offering_picker !!}
                <p class="description daytidy-manual-booking-description {{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Create a booking for phone, email, or walk-in customers.', 'daytidy') }}</p>
            </div>
        </div>

        <div class="daytidy-manual-booking-content">
            {!! $empty_state !!}
        </div>
    </div>
</div>
