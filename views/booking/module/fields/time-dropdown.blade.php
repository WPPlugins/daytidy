<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-time-dropdown">
    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="wui-select {{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}" name="daytidy[time]" title="{{ esc_html__('Select a time', 'daytidy') }}">
        @foreach ($sessions as $session)
        <option
            value="{!! esc_attr($session->startDateTime(\Webilia\WP\Formats\Time::tech())) !!}"
            {{ $request && isset($request->time) && $session->startDateTime(\Webilia\WP\Formats\Time::tech()) === $request->time ? 'selected' : '' }}
        >
            {!! esc_html($session->startTime()) !!}
        </option>
        @endforeach
    </select>
</div>
