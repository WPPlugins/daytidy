<?php defined('ABSPATH') || exit; ?>

<form class="wui daytidy-ui daytidy-form-stack" data-daytidy-customer-portal-cancel-form>
    <input type="hidden" name="_wpnonce" value="{!! esc_attr($nonce_cancel) !!}">
    <div class="daytidy-field-row">
        <div class="daytidy-field-label">
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'fe') }}" for="daytidy-customer-portal-cancel-reason">{{ esc_html__('Cancellation reason', 'daytidy') }}</label>
        </div>
        <div class="daytidy-field-control">
            <textarea class="wui-textarea {{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}" id="daytidy-customer-portal-cancel-reason" name="reason" rows="4" placeholder="{!! esc_attr__('Enter cancellation reason', 'daytidy') !!}"></textarea>
        </div>
    </div>
    <button type="submit" class="wui-button wui-button--danger daytidy-customer-portal-sidebar-button">{{ esc_html__('Cancel booking', 'daytidy') }}</button>
</form>
