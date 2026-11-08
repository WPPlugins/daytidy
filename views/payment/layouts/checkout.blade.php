<?php defined('ABSPATH') || exit; ?>

@php($comment = trim($gateway->comment()))
<div class="wui daytidy-ui daytidy-pg-checkout-form wui-card wui-stack" id="daytidy-pg-checkout-form-{{ $gateway->key() }}">
    @if ($comment)
        <div class="daytidy-pg-checkout-comment daytidy-body-md {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{!! $comment !!}</div>
    @endif

    <div class="daytidy-pg-checkout-actions daytidy-actions-bar {{ \DayTidy\Html::get_daytidy_class('actions-bar', 'fe') }}">
        @yield('form')
    </div>
</div>
