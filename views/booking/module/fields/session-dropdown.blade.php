<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-session-dropdown">
    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="wui-select {{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}" name="daytidy[sessions][]" title="{!! esc_attr__('Select a session', 'daytidy') !!}">
        @foreach ($sessions as $session)
        @php($session_datetime = $session->startDateTime(\Webilia\WP\Formats\DateTime::tech(), $UTC))
        @php($session_availability = $availability[$session_datetime] ?? [])
        @php($availability_text = [])
        @foreach ($session_availability as $item)
            @php($availability_text[] = sprintf(esc_html__('%1$s: %2$d left', 'daytidy'), $item['title'], absint($item['remaining'])))
        @endforeach
        <option
            value="{!! esc_attr($session_datetime) !!}"
            {{ $request && isset($request->sessions) && in_array($session->startDateTime(\Webilia\WP\Formats\DateTime::tech(), new DateTimeZone('UTC')), $request->sessions) ? 'selected' : '' }}
        >
            {!! esc_html($session->periodDateTime()) !!}@if (count($availability_text)) - {!! esc_html(implode(' | ', $availability_text)) !!}@endif
        </option>
        @endforeach
    </select>
</div>
