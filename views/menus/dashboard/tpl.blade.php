<?php
defined('ABSPATH') || exit;

/** @var bool $first_time_setup */
?>

@extends('layouts.default')

@section('subject')
{{ esc_html__('Dashboard', 'daytidy') }}
@endsection

@section('content')
<div class="daytidy-dashboard-page daytidy-dashboard-shell {{ $first_time_setup ? 'daytidy-dashboard-shell--first-time' : 'daytidy-dashboard-shell--active' }}">
    {!! \DayTidy\Admin\CampaignBanners::render('dashboard-top') !!}

    @if ($first_time_setup)
        @include('menus.dashboard.first-time')
    @else
        @include('menus.dashboard.active')
    @endif

    @php
        do_action('DayTidy/A__views/menus/dashboard__content');
    @endphp

    {!! \DayTidy\Admin\CampaignBanners::render('dashboard-bottom') !!}
</div>
@endsection
