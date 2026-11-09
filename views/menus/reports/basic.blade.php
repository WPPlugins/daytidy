<?php defined('ABSPATH') || exit; ?>

@extends('layouts.default')

@section('subject')
    {{ esc_html__('Reports', 'daytidy') }}
@endsection

@section('content')
<div class="{{ esc_attr($wrap_class) }} daytidy-reports-page-shell wui-stack daytidy-stack-lg">
    @php($custom_period = $filters->isCustomPeriod())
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
            </div>
        </div>
    </form>
</div>
@endsection
