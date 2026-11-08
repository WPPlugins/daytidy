<?php defined('ABSPATH') || exit; ?>

@extends('layouts.default')

@section('subject')
{{ esc_html__('Notification Center', 'daytidy') }}
@endsection

@section('content')
@if (!empty($message))
    <div class="daytidy-notification-notice-area">
        {!! \DayTidy\Kses::element($message) !!}
    </div>
@endif

<div class="daytidy-notification-center">
    {!! $content !!}
</div>
@endsection
