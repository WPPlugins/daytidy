<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-coupon daytidy-simple-form daytidy-cluster-sm {{ \DayTidy\Html::get_daytidy_class('simple-form', 'fe') }}" data-nonce="{{ esc_attr(wp_create_nonce('daytidy-apply-coupon')) }}">
    @if ($applied_coupon !== '')
        <span class="daytidy-field-label {{ \DayTidy\Html::get_daytidy_class('fields-label', 'fe') }}">{{ esc_html__('Coupon', 'daytidy') }}</span>
        <div class="daytidy-booking-applied-coupon">
            <span class="wui daytidy-icon-scope"><i class="daytidy-booking-applied-coupon-remove wui-icon daytidy-fe-icon wui-icon--delete" data-daytidy-booking-coupon-remove role="button" tabindex="0" aria-label="{{ esc_attr(sprintf(__('Remove coupon %s', 'daytidy'), $applied_coupon)) }}"></i></span>
            <span class="daytidy-booking-applied-coupon-code">{{ esc_html($applied_coupon) }}</span>
        </div>
    @else
        @php($coupon_id = 'daytidy-booking-coupon-code-' . $booking->getId())
        <div class="daytidy-field-row">
            <label class="daytidy-field-label {{ \DayTidy\Html::get_daytidy_class('fields-label', 'fe') }}" for="{{ esc_attr($coupon_id) }}">{{ esc_html__('Coupon', 'daytidy') }}</label>
            <div class="daytidy-field-control">
                <div class="daytidy-cluster daytidy-cluster-sm">
                    <input type="text" id="{{ esc_attr($coupon_id) }}" class="wui-input daytidy-booking-coupon-code {{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}" value="{!! esc_attr($request->coupon ?? '') !!}">
                    <button type="button" class="wui-button {{ \DayTidy\Html::get_daytidy_class(['button', 'button--secondary'], 'fe') }} daytidy-booking-coupon-apply">{{ esc_html__('Apply', 'daytidy') }}</button>
                </div>
            </div>
        </div>
    @endif
    <div class="daytidy-booking-coupon-message"></div>
</div>
