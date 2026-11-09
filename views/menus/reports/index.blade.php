<?php defined('ABSPATH') || exit; ?>

@extends('layouts.default')

@section('subject')
    {{ esc_html__('Reports', 'daytidy') }}
@endsection

@section('content')
@php
    $booking_counts = $summary['booking_status_counts'] ?? [];
    $payment_counts = $summary['payment_status_counts'] ?? [];
    $revenue = $summary['revenue'] ?? [];
    $revenue_rows = $revenue['by_currency'] ?? [];
    $resources = $summary['resources'] ?? [];
    $coupons = $summary['coupons'] ?? [];
    $customers = $summary['customers'] ?? [];
    $custom_period = $filters->isCustomPeriod();
@endphp

<div class="daytidy-reports-page daytidy-reports-page-shell wui-stack daytidy-stack-lg">
    <form method="get" action="{{ esc_url(admin_url('admin.php')) }}" class="{{ \DayTidy\Html::get_daytidy_class('surface') }} daytidy-reports-filter-form wui-stack daytidy-reports-filter-panel {{ $custom_period ? 'daytidy-reports-filter-form--custom' : '' }}" data-daytidy-reports-filter>
        <input type="hidden" name="page" value="{!! esc_attr(\DayTidy\Menu\Menus\Reports::PAGE) !!}">

        <div class="daytidy-reports-filter-fields">
            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <div class="daytidy-field-label">
                    <label for="daytidy-reports-period" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Period', 'daytidy') }}</label>
                </div>
                <div class="daytidy-field-control">
                    <select class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" name="period" id="daytidy-reports-period" data-daytidy-reports-period>
                        @foreach (\DayTidy\Reports\Filters::periodOptions() as $period_value => $period_label)
                            <option value="{!! esc_attr($period_value) !!}" {{ $filters->period() === $period_value ? 'selected' : '' }}>{!! esc_html($period_label) !!}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="daytidy-field-row {{ $custom_period ? '' : 'daytidy-is-hidden' }} {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}" data-daytidy-reports-custom-date {{ $custom_period ? '' : 'hidden' }}>
                <div class="daytidy-field-label">
                    <label for="daytidy-reports-start-date" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('From', 'daytidy') }}</label>
                </div>
                <div class="daytidy-field-control">
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="date" id="daytidy-reports-start-date" name="start_date" value="{!! esc_attr($filters->startDate()) !!}" {{ $custom_period ? '' : 'disabled' }}>
                </div>
            </div>

            <div class="daytidy-field-row {{ $custom_period ? '' : 'daytidy-is-hidden' }} {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}" data-daytidy-reports-custom-date {{ $custom_period ? '' : 'hidden' }}>
                <div class="daytidy-field-label">
                    <label for="daytidy-reports-end-date" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('To', 'daytidy') }}</label>
                </div>
                <div class="daytidy-field-control">
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="date" id="daytidy-reports-end-date" name="end_date" value="{!! esc_attr($filters->endDate()) !!}" {{ $custom_period ? '' : 'disabled' }}>
                </div>
            </div>

            <div class="daytidy-field-row">
                <div class="daytidy-field-label">
                    <label for="daytidy-reports-offering" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Offering', 'daytidy') }}</label>
                </div>
                <div class="daytidy-field-control">
                    {!! \DayTidy\Form::offerings([
                        'name' => 'daytidy_offering',
                        'class' => 'daytidy-select',
                        'id' => 'daytidy-reports-offering',
                        'show_empty' => true,
                        'empty_label' => esc_html__('All offerings', 'daytidy'),
                        'value' => $filters->offeringId(),
                    ]) !!}
                </div>
            </div>

            <div class="daytidy-field-row">
                <div class="daytidy-field-label">
                    <label for="daytidy-reports-booking-status" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Booking Status', 'daytidy') }}</label>
                </div>
                <div class="daytidy-field-control">
                    {!! \DayTidy\Form::dropdown([
                        'class' => 'wui-select daytidy-select',
                        'name' => \DayTidy\Booking\StateService::META_BOOKING_STATUS,
                        'id' => 'daytidy-reports-booking-status',
                        'show_empty' => true,
                        'empty_label' => esc_html__('All booking statuses', 'daytidy'),
                        'options' => \DayTidy\Data\BookingStatus::options(),
                        'value' => $filters->bookingStatus(),
                    ]) !!}
                </div>
            </div>

            <div class="daytidy-field-row">
                <div class="daytidy-field-label">
                    <label for="daytidy-reports-payment-status" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Payment Status', 'daytidy') }}</label>
                </div>
                <div class="daytidy-field-control">
                    {!! \DayTidy\Form::dropdown([
                        'class' => 'wui-select daytidy-select',
                        'name' => \DayTidy\Booking\StateService::META_PAYMENT_STATUS,
                        'id' => 'daytidy-reports-payment-status',
                        'show_empty' => true,
                        'empty_label' => esc_html__('All payment statuses', 'daytidy'),
                        'options' => \DayTidy\Data\PaymentStatus::options(),
                        'value' => $filters->paymentStatus(),
                    ]) !!}
                </div>
            </div>
        </div>

        <div class="daytidy-reports-filter-actions">
            <div class="wui-inline">
                <button type="submit" class="wui-button daytidy-button">{{ esc_html__('Apply Filters', 'daytidy') }}</button>
                <a class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" href="{{ esc_url(admin_url('admin.php?page=' . \DayTidy\Menu\Menus\Reports::PAGE)) }}">{{ esc_html__('Reset', 'daytidy') }}</a>
            </div>
            <div class="wui-inline daytidy-reports-export-actions">
                @if ($can_export_bookings)
                    <a class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" href="{!! esc_url($booking_export_url) !!}">{{ esc_html__('Export Bookings CSV', 'daytidy') }}</a>
                @endif
                @if ($can_export_customers)
                    <a class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" href="{!! esc_url($customer_export_url) !!}">{{ esc_html__('Export Customers CSV', 'daytidy') }}</a>
                @endif
            </div>
        </div>
    </form>

    <div class="{{ \DayTidy\Html::get_daytidy_class('surface') }} daytidy-reports-results daytidy-reports-results-panel">
        <section class="daytidy-reports-panel wui-stack">
            <div class="wui-section__header daytidy-section-title-bar {{ \DayTidy\Html::get_daytidy_class('section-title-bar') }}">
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-leading-normal daytidy-section-title-bar__title">{{ esc_html__('Booking Counts', 'daytidy') }}</h2>
            </div>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-content-muted">{{ esc_html(sprintf(_n('%s distinct booking in this session date range.', '%s distinct bookings in this session date range.', (int) ($summary['booking_count'] ?? 0), 'daytidy'), number_format_i18n((int) ($summary['booking_count'] ?? 0)))) }}</p>

            @if (count($booking_counts))
                <table class="widefat striped {{ \DayTidy\Html::get_daytidy_class('table') }}">
                    <thead>
                        <tr>
                            <th>{{ esc_html__('Status', 'daytidy') }}</th>
                            <th>{{ esc_html__('Bookings', 'daytidy') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($booking_counts as $status => $count)
                            <tr>
                                <td>{{ esc_html(\DayTidy\Data\BookingStatus::label((string) $status)) }}</td>
                                <td>{{ esc_html(number_format_i18n((int) $count)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                {!! \DayTidy\EmptyState::info(esc_html__('No bookings match these filters.', 'daytidy')) !!}
            @endif
        </section>

        <section class="daytidy-reports-panel wui-stack">
            <div class="wui-section__header daytidy-section-title-bar {{ \DayTidy\Html::get_daytidy_class('section-title-bar') }}">
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-leading-normal daytidy-section-title-bar__title">{{ esc_html__('Revenue And Payments', 'daytidy') }}</h2>
            </div>
            @if (empty($revenue['refund_ledger_ready']))
                {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message_html' => wp_kses_post(esc_html__('Refund ledger data is unavailable, so net revenue may not include refunds recorded before the payment ledger existed.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
            @endif

            @if (count($revenue_rows))
                <table class="widefat striped {{ \DayTidy\Html::get_daytidy_class('table') }}">
                    <thead>
                        <tr>
                            <th>{{ esc_html__('Currency', 'daytidy') }}</th>
                            <th>{{ esc_html__('Gross', 'daytidy') }}</th>
                            <th>{{ esc_html__('Payable', 'daytidy') }}</th>
                            <th>{{ esc_html__('Refunds', 'daytidy') }}</th>
                            <th>{{ esc_html__('Net', 'daytidy') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($revenue_rows as $row)
                            @php($currency = (string) ($row['currency'] ?? ''))
                            <tr>
                                <td>{{ esc_html($currency) }}</td>
                                <td>{{ esc_html(\DayTidy\Render\Price::value((float) ($row['gross'] ?? 0), $currency)) }}</td>
                                <td>{{ esc_html(\DayTidy\Render\Price::value((float) ($row['payable'] ?? 0), $currency)) }}</td>
                                <td>{{ esc_html(\DayTidy\Render\Price::value((float) ($row['refunds'] ?? 0), $currency)) }}</td>
                                <td>{{ esc_html(\DayTidy\Render\Price::value((float) ($row['net'] ?? 0), $currency)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                {!! \DayTidy\EmptyState::info(esc_html__('No revenue is available for these filters.', 'daytidy')) !!}
            @endif
        </section>

        <section class="daytidy-reports-panel wui-stack">
            <div class="wui-section__header daytidy-section-title-bar {{ \DayTidy\Html::get_daytidy_class('section-title-bar') }}">
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-leading-normal daytidy-section-title-bar__title">{{ esc_html__('Resource Utilization', 'daytidy') }}</h2>
            </div>
            {!! \Webilia\UI\Notice::render(['tone' => 'info', 'message_html' => wp_kses_post(esc_html__('This report shows booked resource units and time for resource-backed bookings. It does not calculate percentage utilization against each resource availability schedule.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}

            @if (count($resources))
                <table class="widefat striped {{ \DayTidy\Html::get_daytidy_class('table') }}">
                    <thead>
                        <tr>
                            <th>{{ esc_html__('Resource', 'daytidy') }}</th>
                            <th>{{ esc_html__('Bookings', 'daytidy') }}</th>
                            <th>{{ esc_html__('Booked Units', 'daytidy') }}</th>
                            <th>{{ esc_html__('Booked Hours', 'daytidy') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($resources as $row)
                            <tr>
                                <td>{{ esc_html($row['resource_name'] ?? '') }}</td>
                                <td>{{ esc_html(number_format_i18n((int) ($row['booking_count'] ?? 0))) }}</td>
                                <td>{{ esc_html(number_format_i18n((int) ($row['booked_units'] ?? 0))) }}</td>
                                <td>{{ esc_html(number_format_i18n(((int) ($row['booked_minutes'] ?? 0)) / 60, 2)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                {!! \DayTidy\EmptyState::info(esc_html__('No resource-backed bookings match these filters.', 'daytidy')) !!}
            @endif
        </section>

        <section class="daytidy-reports-panel wui-stack">
            <div class="wui-section__header daytidy-section-title-bar {{ \DayTidy\Html::get_daytidy_class('section-title-bar') }}">
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-leading-normal daytidy-section-title-bar__title">{{ esc_html__('Coupon Usage', 'daytidy') }}</h2>
            </div>
            @if (empty($summary['coupons_enabled']))
                {!! \DayTidy\EmptyState::info(esc_html__('Coupons are not enabled.', 'daytidy')) !!}
            @elseif (count($coupons))
                <table class="widefat striped {{ \DayTidy\Html::get_daytidy_class('table') }}">
                    <thead>
                        <tr>
                            <th>{{ esc_html__('Coupon', 'daytidy') }}</th>
                            <th>{{ esc_html__('Uses', 'daytidy') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($coupons as $row)
                            <tr>
                                <td>{{ esc_html($row['code'] ?? '') }}</td>
                                <td>{{ esc_html(number_format_i18n((int) ($row['usage'] ?? 0))) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                {!! \DayTidy\EmptyState::info(esc_html__('No coupon usage matches these filters.', 'daytidy')) !!}
            @endif
        </section>

        @if ($can_export_customers)
            <section class="daytidy-reports-panel wui-stack">
                <div class="wui-section__header daytidy-section-title-bar {{ \DayTidy\Html::get_daytidy_class('section-title-bar') }}">
                    <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-leading-normal daytidy-section-title-bar__title">{{ esc_html__('Customers', 'daytidy') }}</h2>
                </div>
                @if (count($customers))
                    <table class="widefat striped {{ \DayTidy\Html::get_daytidy_class('table') }}">
                        <thead>
                            <tr>
                                <th>{{ esc_html__('Customer', 'daytidy') }}</th>
                                <th>{{ esc_html__('Email', 'daytidy') }}</th>
                                <th>{{ esc_html__('Bookings', 'daytidy') }}</th>
                                <th>{{ esc_html__('Quantity', 'daytidy') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($customers as $row)
                                <tr>
                                    <td>{{ esc_html($row['customer_name'] ?? '') }}</td>
                                    <td>{{ esc_html($row['customer_email'] ?? '') }}</td>
                                    <td>{{ esc_html(number_format_i18n((int) ($row['booking_count'] ?? 0))) }}</td>
                                    <td>{{ esc_html(number_format_i18n((int) ($row['quantity'] ?? 0))) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    {!! \DayTidy\EmptyState::info(esc_html__('No customer data matches these filters.', 'daytidy')) !!}
                @endif
            </section>
        @endif
    </div>
</div>
@endsection
