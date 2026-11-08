<?php defined('ABSPATH') || exit; ?>

@extends('layouts.default')

@section('subject')
{{ esc_html__('Settings', 'daytidy') }}
@endsection

@section('content')
@if (($tabs['selected'] ?? 'general') === 'general')
{!! $content !!}
@else
<div class="daytidy-settings-page-layout daytidy-metabox-stuck">
    @include('menus.settings.partials.vertical-tabs', [
        'tabs' => $tabs,
        'show_general_sections' => false,
        'show_booking_sections' => ($tabs['selected'] ?? '') === 'booking',
    ])

    <div class="daytidy-vertical-tab-contents-wrapper daytidy-settings-page-content {{ \DayTidy\Html::get_daytidy_class(['surface', 'vertical-tab-contents-wrapper']) }}">
        {!! $content !!}
    </div>
</div>
@endif
@endsection
