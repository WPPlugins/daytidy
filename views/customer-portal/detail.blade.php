<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-fe-ui daytidy-customer-portal daytidy-customer-portal-detail"
     data-daytidy-customer-portal
     data-daytidy-customer-portal-token="{{ esc_attr($token) }}"
     data-daytidy-customer-portal-confirm="{{ esc_attr__('Cancel this booking?', 'daytidy') }}"
     data-daytidy-customer-portal-request-failed="{{ esc_attr__('Request failed.', 'daytidy') }}">
    <header class="daytidy-customer-portal-header daytidy-customer-portal-intro">
        <a class="daytidy-customer-portal-back" href="{{ esc_url($portal_url) }}">
            <span class="wui daytidy-icon-scope"><i class="wui-icon daytidy-fe-icon wui-icon--move-left daytidy-dir-flip daytidy-me-2" aria-hidden="true"></i></span>
            <span class="daytidy-customer-portal-back-label">{{ esc_html__('Back to bookings', 'daytidy') }}</span>
        </a>
        <div class="daytidy-customer-portal-detail-heading">
            <h1 class="daytidy-fe-title--xl">{!! esc_html($summary['offering']) !!}</h1>
            <div class="daytidy-customer-portal-statuses">
                {!! wp_kses_post($summary['booking_badge']) !!}
                {!! wp_kses_post($summary['payment_badge']) !!}
            </div>
        </div>
        <p class="daytidy-fe-body-md">{{ esc_html__('Booking information, payment details and available management options.', 'daytidy') }}</p>
    </header>

    <div class="daytidy-customer-portal-detail-columns">
        <div class="daytidy-customer-portal-detail-main">
            <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-summary-panel" aria-label="{{ esc_attr__('Booking information', 'daytidy') }}">
                <dl class="daytidy-customer-portal-data">
                    <div class="daytidy-customer-portal-data-row"><dt class="daytidy-customer-portal-data-label">{{ esc_html__('Reference', 'daytidy') }}</dt><dd class="daytidy-customer-portal-data-value">{{ esc_html($summary['ref']) }}</dd></div>
                    <div class="daytidy-customer-portal-data-row"><dt class="daytidy-customer-portal-data-label">{{ esc_html__('Date and time', 'daytidy') }}</dt><dd class="daytidy-customer-portal-data-value">{{ esc_html($summary['date']) }}</dd></div>
                    <div class="daytidy-customer-portal-data-row"><dt class="daytidy-customer-portal-data-label">{{ esc_html__('Booker email', 'daytidy') }}</dt><dd class="daytidy-customer-portal-data-value">{{ esc_html($summary['email']) }}</dd></div>
                    @if (!$payment_summary)
                        <div class="daytidy-customer-portal-data-row"><dt class="daytidy-customer-portal-data-label">{{ esc_html__('Total', 'daytidy') }}</dt><dd class="daytidy-customer-portal-data-value">{!! wp_kses_post($summary['total']) !!}</dd></div>
                    @endif
                    @if ($sections['coupon'])
                        <div class="daytidy-customer-portal-data-row"><dt class="daytidy-customer-portal-data-label">{{ esc_html__('Coupon', 'daytidy') }}</dt><dd class="daytidy-customer-portal-data-value">{{ esc_html($sections['coupon']) }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($payment_summary)
                @php
                    $payment_rows = [
                        'booking_total' => __('Booking total', 'daytidy'),
                        'deposit_due' => __('Deposit', 'daytidy'),
                        'amount_paid' => __('Payments received', 'daytidy'),
                        'amount_refunded' => __('Refunded', 'daytidy'),
                        'outstanding_balance' => __('Outstanding balance', 'daytidy'),
                    ];
                    $currency = $payment_summary['currency'];
                @endphp
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-content-panel">
                    <h2 class="daytidy-fe-title--lg">{{ esc_html__('Payment summary', 'daytidy') }}</h2>
                    <dl class="daytidy-customer-portal-data">
                        @foreach ($payment_rows as $key => $label)
                            <div class="daytidy-customer-portal-data-row">
                                <dt class="daytidy-customer-portal-data-label">{{ $label }}</dt>
                                <dd class="daytidy-customer-portal-data-value{{ $loop->last ? ' daytidy-font-semibold' : '' }}">{{ \DayTidy\Render\Price::value($payment_summary[$key], $currency) }} {{ $currency }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if (count($sections['sessions']))
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-content-panel">
                    <h2 class="daytidy-fe-title--lg">{{ esc_html__('Sessions', 'daytidy') }}</h2>
                    <ul class="daytidy-list {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
                        @foreach ($sections['sessions'] as $session)
                            <li>{{ esc_html($session) }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($sections['options']))
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-content-panel">
                    <h2 class="daytidy-fe-title--lg">{{ esc_html__('Options', 'daytidy') }}</h2>
                    <ul class="daytidy-list daytidy-customer-portal-detail-rows {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
                        @foreach ($sections['options'] as $option)
                            <li class="daytidy-list-row {{ \DayTidy\Html::get_daytidy_class('list-row', 'fe') }}">
                                <span class="daytidy-list-row-primary {{ \DayTidy\Html::get_daytidy_class('list-row-primary', 'fe') }}">{{ esc_html($option['title']) }} × {{ absint($option['quantity']) }}</span>
                                <span class="daytidy-customer-portal-option-price">{!! wp_kses_post($option['price']) !!}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($sections['resources']))
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-content-panel">
                    <h2 class="daytidy-fe-title--lg">{{ esc_html__('Resources', 'daytidy') }}</h2>
                    <ul class="daytidy-list daytidy-customer-portal-detail-rows {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
                        @foreach ($sections['resources'] as $resource)
                            <li>
                                <span class="daytidy-customer-portal-resource-name">{{ esc_html($resource['name']) }}</span>
                                @if ($resource['role'])
                                    <span class="daytidy-customer-portal-resource-role">{{ esc_html($resource['role']) }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($sections['participants']))
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-content-panel">
                    <h2 class="daytidy-fe-title--lg">{{ esc_html__('Participants', 'daytidy') }}</h2>
                    <ul class="daytidy-list daytidy-customer-portal-detail-rows {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
                        @foreach ($sections['participants'] as $participant)
                            <li class="daytidy-list-row {{ \DayTidy\Html::get_daytidy_class('list-row', 'fe') }}">
                                <span class="daytidy-list-row-primary daytidy-customer-portal-participant {{ \DayTidy\Html::get_daytidy_class('list-row-primary', 'fe') }}">
                                    <span class="daytidy-customer-portal-participant-name">{{ esc_html($participant['label']) }}</span>
                                    @if (!empty($participant['fields']))
                                        <span class="daytidy-customer-portal-participant-fields">
                                            @foreach ($participant['fields'] as $field)
                                                <span class="daytidy-customer-portal-participant-field"><strong class="daytidy-customer-portal-participant-field-label">{{ esc_html($field['label']) }}:</strong> {{ esc_html($field['value']) }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                </span>
                                @if ($participant['email'] && $participant['label'] !== $participant['email'])
                                    <span class="daytidy-customer-portal-participant-email">{{ esc_html($participant['email']) }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <aside class="daytidy-customer-portal-detail-sidebar" aria-label="{{ esc_attr__('Booking management', 'daytidy') }}">
            @if ($can_manage && $can_pay_balance)
                @include('customer-portal.partials.pay-balance')
            @endif
            @if ($is_cancelled)
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-management-panel">
                    <h2 class="daytidy-fe-title">{{ esc_html__('Manage Booking', 'daytidy') }}</h2>
                    {!! \Webilia\UI\Notice::render(['tone' => 'success', 'message_html' => wp_kses_post(esc_html__('Your booking has been cancelled.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => esc_html__('Dismiss notice', 'daytidy')]) !!}
                    <a class="wui-button wui-button--neutral daytidy-customer-portal-sidebar-button" href="{{ esc_url($portal_url) }}">{{ esc_html__('Back to bookings', 'daytidy') }}</a>
                </section>
            @elseif (!$can_cancel && (!$can_pay_balance || $can_manage))
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-management-panel">
                    <h2 class="daytidy-fe-title">{{ esc_html__('Manage Booking', 'daytidy') }}</h2>
                    {!! \Webilia\UI\Notice::render(['tone' => 'info', 'message_html' => wp_kses_post(esc_html($cannot_cancel_reason)), 'dismissible' => true, 'dismiss_label' => esc_html__('Dismiss notice', 'daytidy')]) !!}
                </section>
            @elseif ($can_manage)
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-management-panel" data-daytidy-customer-portal-cancel-wrap>
                    <h2 class="daytidy-fe-title">{{ esc_html__('Cancel booking', 'daytidy') }}</h2>
                    <div class="daytidy-customer-portal-message" data-daytidy-customer-portal-message aria-live="polite"></div>
                    @include('customer-portal.partials.cancel-form')
                </section>
            @else
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-management-panel" data-daytidy-customer-portal-verify>
                    <h2 class="daytidy-fe-title">{{ esc_html__('Verify your email', 'daytidy') }}</h2>
                    <p class="daytidy-fe-body-md">{{ esc_html__('Verify the booker email to manage this booking.', 'daytidy') }}</p>
                    <div class="daytidy-customer-portal-message" data-daytidy-customer-portal-message aria-live="polite"></div>
                    <button type="button" class="wui-button wui-button--neutral daytidy-customer-portal-sidebar-button" data-daytidy-customer-portal-send-code data-nonce="{{ esc_attr($nonce_send) }}">{{ esc_html__('Send verification code', 'daytidy') }}</button>
                </section>
                <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-management-panel daytidy-is-hidden" data-daytidy-customer-portal-code-panel aria-hidden="true">
                    <h2 class="daytidy-fe-title">{{ esc_html__('Enter verification code', 'daytidy') }}</h2>
                    <div class="daytidy-customer-portal-message" data-daytidy-customer-portal-message aria-live="polite"></div>
                    <button type="button" class="wui-button wui-button--neutral daytidy-customer-portal-sidebar-button" data-daytidy-customer-portal-send-code data-nonce="{{ esc_attr($nonce_send) }}">{{ esc_html__('Send verification code', 'daytidy') }}</button>
                    @php($code_id = 'daytidy-customer-portal-code-' . wp_generate_uuid4())
                    <form class="daytidy-form-stack daytidy-customer-portal-code-form" data-daytidy-customer-portal-code-form>
                        <input type="hidden" name="_wpnonce" value="{!! esc_attr($nonce_verify) !!}">
                        <div class="daytidy-field-row">
                            <div class="daytidy-field-label"><label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'fe') }}" for="{{ esc_attr($code_id) }}">{{ esc_html__('Verification code', 'daytidy') }}</label></div>
                            <div class="daytidy-field-control"><input class="wui-input {{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}" type="text" id="{{ esc_attr($code_id) }}" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="{!! esc_attr__('Enter the code from your email', 'daytidy') !!}"></div>
                        </div>
                        <button type="submit" class="wui-button daytidy-customer-portal-sidebar-button">{{ esc_html__('Verify code', 'daytidy') }}</button>
                    </form>
                </section>
                <div class="daytidy-form-stack daytidy-form-double-space daytidy-is-hidden" data-daytidy-customer-portal-cancel-wrap aria-hidden="true">
                    @if ($can_pay_balance)
                        @include('customer-portal.partials.pay-balance')
                    @endif
                    @if ($can_cancel)
                        <section class="wui-card daytidy-customer-portal-panel daytidy-customer-portal-management-panel">
                            <h2 class="daytidy-fe-title">{{ esc_html__('Cancel booking', 'daytidy') }}</h2>
                            <div class="daytidy-customer-portal-message" data-daytidy-customer-portal-message aria-live="polite"></div>
                            @include('customer-portal.partials.cancel-form')
                        </section>
                    @endif
                </div>
            @endif
        </aside>
    </div>
</div>
