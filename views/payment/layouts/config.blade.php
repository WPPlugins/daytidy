<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-pg-config-form daytidy-stack daytidy-stack-lg" id="daytidy-pg-config-form-{{ $gateway->key() }}">
    @yield('notice')
    <div class="daytidy-pg-title-wrapper {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-gateways-{{ $gateway->key() }}-status">{{ sprintf(esc_html__('Activate %s', 'daytidy'), $gateway->name()) }}</label>
        {!! \DayTidy\Form::switcher([
            'name' => 'daytidy[gateways]['.$gateway->key().'][status]',
            'id' => 'daytidy-gateways-'.$gateway->key().'-status',
            'toggle' => '#daytidy-gateways-'.$gateway->key().'-options-wrapper',
            'value' => $status ?? ($options['status'] ?? 0),
        ]) !!}
    </div>
    <div class="{{ (isset($status) && $status) || (isset($options['status']) && $options['status']) ? '' : 'daytidy-is-hidden' }}" id="daytidy-gateways-{{ $gateway->key() }}-options-wrapper">
        <div class="daytidy-pg-settings-fields daytidy-flex daytidy-flex-col daytidy-gap-4">
                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    {!! \DayTidy\Form::label([
                        'title' => __('Name', 'daytidy'),
                        'for' => 'daytidy-gateways-'.$gateway->key().'-name',
                    ]) !!}
                    {!! \DayTidy\Form::text([
                        'class' => is_admin() ? 'wui-input daytidy-input' : 'wui-input',
                        'name' => 'daytidy[gateways]['.$gateway->key().'][name]',
                        'id' => 'daytidy-gateways-'.$gateway->key().'-name',
                        'placeholder' => __('Display Name', 'daytidy'),
                        'value' => $options['name'] ?? '',
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('This option allows you to customize the name of the payment gateway to whatever you prefer.', 'daytidy') }}</p>
                </div>
                @yield('options')
                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }} daytidy-pg-position-wrapper">
                    {!! \DayTidy\Form::label([
                        'title' => __('Position', 'daytidy'),
                        'for' => 'daytidy-gateways-'.$gateway->key().'-position',
                    ]) !!}
                    {!! \DayTidy\Form::number([
                        'class' => is_admin() ? 'wui-input daytidy-input' : 'wui-input',
                        'name' => 'daytidy[gateways]['.$gateway->key().'][position]',
                        'id' => 'daytidy-gateways-'.$gateway->key().'-position',
                        'placeholder' => __('Gateway Position', 'daytidy'),
                        'value' => $options['position'] ?? '',
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{!! sprintf(esc_html__('This option allows you to determine the order in which %s gateway is shown to customers during checkout.', 'daytidy'), '<strong class="daytidy-payment-gateway-name">'.$gateway->name().'</strong>') !!}</p>
                </div>
                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    {!! \DayTidy\Form::label([
                        'title' => __('Comment', 'daytidy'),
                        'for' => 'daytidy-gateways-'.$gateway->key().'-comment',
                    ]) !!}
                    {!! \DayTidy\Form::editor([
                        'name' => 'daytidy[gateways]['.$gateway->key().'][comment]',
                        'id' => 'daytidy-gateways-'.$gateway->key().'-comment',
                        'value' => $options['comment'] ?? '',
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('The comment will be displayed to users during the payment process. You can use this option to provide guidance or instructions for payment. HTML, images, and shortcodes are supported.', 'daytidy') }}</p>
                </div>
                <div class="daytidy-pg-automation-wrapper {{ \DayTidy\Html::get_daytidy_class('accordion') }}">
                    <button type="button" class="{{ \DayTidy\Html::get_daytidy_class(['title--sm', 'accordion-header', 'toggle-bar']) }} daytidy-leading-snug daytidy-toggle-bar" data-toggle="#daytidy-pg-automation-options-{{ $gateway->key() }}" aria-controls="daytidy-pg-automation-options-{{ $gateway->key() }}" aria-expanded="true">
                        {{ esc_html__('Booking Automation', 'daytidy') }}
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--up-arrow-s"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--down-arrow-s daytidy-is-hidden"></span></span>
                        </span>
                    </button>
                    <div id="daytidy-pg-automation-options-{{ $gateway->key() }}" class="{{ \DayTidy\Html::get_daytidy_class('accordion-body') }} daytidy-flex daytidy-flex-col daytidy-gap-4">
                        <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            {!! \DayTidy\Form::label([
                                'title' => __('Auto Confirm Booking', 'daytidy'),
                                'for' => 'daytidy-gateways-'.$gateway->key().'-auto-confirm',
                            ]) !!}
                            {!! \DayTidy\Form::dropdown([
                                'class' => is_admin() ? 'wui-select daytidy-select' : 'wui-select',
                                'name' => 'daytidy[gateways]['.$gateway->key().'][auto-confirm]',
                                'id' => 'daytidy-gateways-'.$gateway->key().'-auto-confirm',
                                'options' => [
                                    'global' => esc_html__('Inherit from global options', 'daytidy'),
                                    'off' => esc_html__('Disabled', 'daytidy'),
                                    'on' => esc_html__('Enabled', 'daytidy'),
                                ],
                                'value' => $options['auto-confirm'] ?? 'global',
                            ]) !!}
                        </div>
                    </div>
                </div>
                <div class="{{ \DayTidy\Html::get_daytidy_class('accordion') }}">
                    <button type="button" class="{{ \DayTidy\Html::get_daytidy_class(['title--sm', 'accordion-header', 'toggle-bar']) }} daytidy-leading-snug daytidy-toggle-bar" data-toggle="#daytidy-pg-appreciation-options-{{ $gateway->key() }}" aria-controls="daytidy-pg-appreciation-options-{{ $gateway->key() }}" aria-expanded="false">
                        {{ esc_html__('Appreciation', 'daytidy') }}
                        <span class="daytidy-toggle-bar-icons {{ \DayTidy\Html::get_daytidy_class(['accordion-indicator', 'toggle-bar-icons']) }}" aria-hidden="true">
                            <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--up-arrow-s daytidy-is-hidden"></span></span>
                            <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--down-arrow-s"></span></span>
                        </span>
                    </button>
                    <div class="{{ \DayTidy\Html::get_daytidy_class('accordion-body') }} daytidy-flex daytidy-flex-col daytidy-gap-4 daytidy-is-hidden" id="daytidy-pg-appreciation-options-{{ $gateway->key() }}">
                        <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            {!! \DayTidy\Form::label([
                                'title' => __('Appreciation Page', 'daytidy'),
                                'for' => 'daytidy-gateways-'.$gateway->key().'-redirect',
                            ]) !!}
                            {!! \DayTidy\Form::pages([
                                'class' => is_admin() ? 'wui-select daytidy-select ' . \DayTidy\Html::get_daytidy_class('fields', 'admin') : 'wui-select',
                                'name' => 'daytidy[gateways]['.$gateway->key().'][redirect]',
                                'id' => 'daytidy-gateways-'.$gateway->key().'-redirect',
                                'show_empty' => true,
                                'value' => (int) ($options['redirect'] ?? 0),
                            ]) !!}
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__("A page that shows after successful payment or booking, expressing gratitude and providing confirmation.", 'daytidy') }}</p>
                        </div>
                        <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            {!! \DayTidy\Form::label([
                                'title' => __('Appreciation Message', 'daytidy'),
                                'for' => 'daytidy-gateways-'.$gateway->key().'-appreciation',
                            ]) !!}
                            {!! \DayTidy\Form::editor([
                                'name' => 'daytidy[gateways]['.$gateway->key().'][appreciation]',
                                'id' => 'daytidy-gateways-'.$gateway->key().'-appreciation',
                                'value' => $options['appreciation'] ?? '',
                            ]) !!}
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__("A custom message displayed to express gratitude for the user's booking or payment. HTML, images, and shortcodes are supported.", 'daytidy') }}</p>
                        </div>
                    </div>
                </div>
        </div>
    </div>
</div>
