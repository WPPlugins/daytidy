<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-date-dropdown">
    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="wui-select {{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}" name="daytidy[date]" title="{{ esc_html__('Select a date', 'daytidy') }}">
        @foreach ($sessions as $session)
        <option
            value="{!! esc_attr($session->startDateTime(\Webilia\WP\Formats\Date::tech())) !!}"
            {{ $request && isset($request->date) && $session->startDateTime(\Webilia\WP\Formats\Date::tech()) === $request->date ? 'selected' : '' }}
        >
            {!! esc_html($session->startDate()) !!}
        </option>
        @endforeach
    </select>
</div>
