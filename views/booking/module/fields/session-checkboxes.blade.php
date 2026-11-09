<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-session-checkboxes">
    <ul class="daytidy-ul daytidy-list daytidy-booking-session-list {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
        @foreach ($sessions as $session)
        @php($session_datetime = $session->startDateTime(\Webilia\WP\Formats\DateTime::tech(), $UTC))
        @php($session_availability = $availability[$session_datetime] ?? [])
        <li class="daytidy-list-row daytidy-booking-session {{ \DayTidy\Html::get_daytidy_class('list-row', 'fe') }}">
            <label class="wui-choice daytidy-booking-session-label">
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}"
                    type="checkbox"
                    name="daytidy[sessions][]"
                    value="{!! esc_attr($session_datetime) !!}"
                    {{ $request && isset($request->sessions) && in_array($session->startDateTime(\Webilia\WP\Formats\DateTime::tech(), new DateTimeZone('UTC')), $request->sessions) ? 'checked' : '' }}
                >
                <span class="daytidy-booking-session-date">{{ $session->periodDateTime() }}</span>
            </label>
            @if (count($session_availability))
            <div class="daytidy-booking-session-availability">
                @foreach ($session_availability as $item)
                    <span class="daytidy-booking-session-availability-item">{{ sprintf(esc_html__('%1$s: %2$d left', 'daytidy'), $item['title'], absint($item['remaining'])) }}</span>
                @endforeach
            </div>
            @endif
        </li>
        @endforeach
    </ul>
</div>
