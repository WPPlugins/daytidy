<?php defined('ABSPATH') || exit; ?>

@extends('layouts.default')

@section('subject')
{{ esc_html__('Settings', 'daytidy') }}
@endsection

@section('content')
{!! \DayTidy\Admin\CampaignBanners::render('settings-top') !!}

@if (($tabs['selected'] ?? 'general') === 'general')
{!! $content !!}
@else
<div class="daytidy-settings-page-layout daytidy-metabox-stuck">
    @if (($tabs['selected'] ?? '') === 'ai-agents')
        @include('menus.ai-agents.navigation')
    @else
        @include('menus.settings.partials.vertical-tabs', [
            'tabs' => $tabs,
            'show_general_sections' => false,
            'show_booking_sections' => ($tabs['selected'] ?? '') === 'booking',
        ])
    @endif

    <div class="daytidy-vertical-tab-contents-wrapper daytidy-settings-page-content {{ \DayTidy\Html::get_daytidy_class(['surface', 'vertical-tab-contents-wrapper']) }}">
        {!! $content !!}
    </div>
</div>
@endif

{!! \DayTidy\Admin\CampaignBanners::render('settings-bottom') !!}
@endsection
