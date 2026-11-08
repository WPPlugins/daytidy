<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-settings-wrap daytidy-payment-form-wrap">
    <form id="daytidy_settings_form" class="daytidy-simple-form daytidy-form-stack {{ \DayTidy\Html::get_daytidy_class('simple-form') }}" data-success-toast="true" data-error-toast="true" data-message=".daytidy-message" data-action="daytidy-save-payment-form">

        <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Payment', 'daytidy') }}</h3>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Choose how customers pay for bookings.', 'daytidy') }}</p>
        </div>

        @php
            $method = $config['method'] ?? 'gateways';
            $has_cart_integrated = !empty($cart_integrated);
            if (!$has_cart_integrated || !in_array($method, ['woo', 'gateways'], true)) $method = 'gateways';
        @endphp

        {!! \DayTidy\Form::hidden([
            'name' => 'daytidy[method]',
            'id' => 'daytidy_method_input',
            'value' => $method,
        ]) !!}

        <div class="daytidy-payment-method-control">
            @if ($has_cart_integrated)
            <div class="daytidy-payment-method-switcher" role="group" aria-label="{{ esc_attr__('Payment method', 'daytidy') }}">
                <button type="button"
                    data-method="woo"
                    data-description="{{ esc_attr__('Use the WooCommerce cart to manage bookings alongside other products.', 'daytidy') }}"
                    class="wui-button wui-button--tertiary daytidy-payment-method-option daytidy-focus-ring {{ $method === 'woo' ? 'daytidy-is-active' : '' }}"
                    aria-pressed="{{ $method === 'woo' ? 'true' : 'false' }}"
                >
                    <span class="daytidy-payment-method-label {{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ esc_html__('WooCommerce Cart', 'daytidy') }}</span>
                </button>
                <button type="button"
                    data-method="gateways"
                    data-description="{{ esc_attr__('Use independent gateways for a streamlined, direct payment experience.', 'daytidy') }}"
                    class="wui-button wui-button--tertiary daytidy-payment-method-option daytidy-focus-ring {{ $method === 'gateways' ? 'daytidy-is-active' : '' }}"
                    aria-pressed="{{ $method === 'gateways' ? 'true' : 'false' }}"
                >
                    <span class="daytidy-payment-method-label {{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ esc_html__('Independent Gateways', 'daytidy') }}</span>
                </button>
            </div>
            @endif
            <p class="daytidy-payment-method-description {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600">
                {{ $method === 'woo'
                    ? esc_html__('Use the WooCommerce cart to manage bookings alongside other products.', 'daytidy')
                    : esc_html__('Use independent gateways for a streamlined, direct payment experience.', 'daytidy') }}
            </p>
        </div>

        <div class="daytidy-payment-method-content">
            @if ($has_cart_integrated)
                <div class="daytidy-payment-method-woo-content {{ $method === 'woo' ? 'daytidy-is-active' : '' }}">
                    @if (!apply_filters('DayTidy/F__DayTidy/PaymentForm__wooSatisfied/satisfied', false))
                        {!! \Webilia\UI\Notice::render(array_merge(['tone' => 'danger', 'message_html' => wp_kses_post(__('WooCommerce is required but not installed. Please install and activate the WooCommerce plugin to enable payment processing.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')], ['class' => 'daytidy-mb-4'])) !!}
                    @endif
                    {!! \DayTidy\Html::accordion($cart_integrated) !!}
                </div>
            @endif
            <div class="daytidy-payment-method-gateways-content {{ $method === 'gateways' ? 'daytidy-is-active' : '' }}">
                {!! \DayTidy\Html::accordion($independents) !!}
            </div>
        </div>

        <div class="daytidy-row daytidy-settings-save-row daytidy-payment-save-row">
            <div class="daytidy-col-12 daytidy-flex daytidy-gap-3">
                {!! \DayTidy\Form::nonce('daytidy-save-payment-form') !!}
                {!! \DayTidy\Form::submit([
                    'label' => esc_html__('Save', 'daytidy'),
                    'id' => 'daytidy_settings_save_button',
                    'class' => 'wui-button daytidy-button daytidy-form-submit',
                ]) !!}
                <div class="daytidy-message"></div>
            </div>
        </div>

    </form>
</div>
