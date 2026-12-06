<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-schedule">
    @if (\DayTidy\SingleOffering\Context::current())
    <div class="daytidy-single-offering-schedule-date-time">
        <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon daytidy-fe-icon wui-icon--time-half-pass"></i></span>
        <div class="daytidy-single-offering-schedule-date-time-content">
            <h3 class="daytidy-single-offering-schedule-label">{!! esc_html__('Date', 'daytidy') !!}</h3>
            <p class="daytidy-single-offering-schedule-value">{{ $session->startDate() }} · {{ $session->startTime() }}–{{ $session->endTime() }}</p>
        </div>
    </div>
    @else
    <div class="daytidy-seg-schedule-date">
        <div><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-fe-icon wui-icon--clipboard-clock"></span></span></div>
        <div>
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! esc_html__('Date', 'daytidy') !!}</h3>
            <div class="daytidy-date">{{ $session->startDate() }}</div>
        </div>
    </div>
    <div class="daytidy-seg-schedule-time">
        <div><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-fe-icon wui-icon--time-half-pass"></span></span></div>
        <div>
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! esc_html__('Time', 'daytidy') !!}</h3>
            <div class="daytidy-time">
                <span class="daytidy-time-section-start">{{ $session->startTime() }}</span>
                <span class="daytidy-time-section-separator"> - </span>
                <span class="daytidy-time-section-end">{{ $session->endTime() }}</span>
            </div>
        </div>
    </div>
    @endif
</div>
