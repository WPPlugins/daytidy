<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui wui-stack daytidy-manual-booking-edit daytidy-booking-customer-notes-panel">
    <div class="wui-section__header daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('Customer and Admin Notes', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Edit customer details and notes without changing the booking date, options, resources, or price.', 'daytidy') }}</p>
    </div>

    <div class="daytidy-form-stack daytidy-booking-customer-notes-fields">
        <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <div class="daytidy-field-label"><label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-edit-first-name">{{ esc_html__('First Name', 'daytidy') }}</label></div>
            <div class="daytidy-field-control"><input type="text" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat" id="daytidy-edit-first-name" name="daytidy[manual_edit][first_name]" value="{!! esc_attr($booking->meta_get('daytidy_first_name', '')) !!}"></div>
        </div>
        <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <div class="daytidy-field-label"><label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-edit-last-name">{{ esc_html__('Last Name', 'daytidy') }}</label></div>
            <div class="daytidy-field-control"><input type="text" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat" id="daytidy-edit-last-name" name="daytidy[manual_edit][last_name]" value="{!! esc_attr($booking->meta_get('daytidy_last_name', '')) !!}"></div>
        </div>
        <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <div class="daytidy-field-label"><label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-edit-email">{{ esc_html__('Email', 'daytidy') }}</label></div>
            <div class="daytidy-field-control"><input type="email" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat" id="daytidy-edit-email" name="daytidy[manual_edit][email]" value="{!! esc_attr($booking->meta_get('daytidy_email', '')) !!}"></div>
        </div>
        <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <div class="daytidy-field-label"><label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-edit-gateway-ref">{{ esc_html__('Gateway Ref ID', 'daytidy') }}</label></div>
            <div class="daytidy-field-control"><input type="text" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat" id="daytidy-edit-gateway-ref" name="daytidy[manual_edit][gateway_ref_id]" value="{!! esc_attr($transaction->getGatewayRefId()) !!}"></div>
        </div>
        <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <div class="daytidy-field-label"><label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-edit-admin-note">{{ esc_html__('Admin Note', 'daytidy') }}</label></div>
            <div class="daytidy-field-control"><textarea class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-textarea daytidy-textarea widefat" id="daytidy-edit-admin-note" name="daytidy[manual_edit][admin_note]" rows="1">{!! esc_textarea($booking->meta_get('daytidy_admin_note', '')) !!}</textarea></div>
        </div>
        <div class="daytidy-row daytidy-field-row daytidy-booking-customer-notes-notifications">
            <div class="daytidy-field-label {{ \DayTidy\Html::get_daytidy_class('description--md', 'admin') }} daytidy-leading-snug daytidy-font-medium daytidy-text-neutral-600">{{ esc_html__('Notifications', 'daytidy') }}</div>
            <div class="daytidy-field-control">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-manual-booking-checkbox">
                    <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="daytidy[manual_edit][resend_created_notification]" value="1">
                    <span class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} daytidy-text-feedback-neutral-700">{{ esc_html__('Resend booking created notifications after saving', 'daytidy') }}</span>
                </label>
            </div>
        </div>
    </div>
</div>
