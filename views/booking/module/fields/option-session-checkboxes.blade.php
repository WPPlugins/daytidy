<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-option-session-checkboxes">
    <ul class="daytidy-ul daytidy-form-stack">
        @foreach ($groups as $group)
            @php($option = $group['option'])
            @php($sessions = $group['sessions'] ?? [])
            @php($availability = $group['availability'] ?? [])
            @php($selected_sessions = $booking->sessionsForOption($option->id()))
            <li>
                <fieldset class="daytidy-booking-option-session-group daytidy-form-stack">
                    <legend class="daytidy-heading-4 {{ \DayTidy\Html::get_daytidy_class('heading-4', 'fe') }}">{{ $option->title() }}</legend>
                    <input type="hidden" name="daytidy[option_sessions][{!! esc_attr($option->id()) !!}][]" value="">
                    <ul class="daytidy-ul daytidy-list daytidy-booking-session-list {{ \DayTidy\Html::get_daytidy_class('list', 'fe') }}">
                    @forelse ($sessions as $session)
                        @php($session_datetime = $session->startDateTime(\Webilia\WP\Formats\DateTime::tech(), $UTC))
                        @php($session_availability = $availability[$session_datetime] ?? [])
                        <li class="daytidy-list-row daytidy-booking-session {{ \DayTidy\Html::get_daytidy_class('list-row', 'fe') }}">
                        <label class="wui-choice daytidy-booking-session-label">
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}"
                                type="checkbox"
                                name="daytidy[option_sessions][{!! esc_attr($option->id()) !!}][]"
                                value="{!! esc_attr($session_datetime) !!}"
                                {{ in_array($session_datetime, $selected_sessions, true) ? 'checked' : '' }}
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
                    @empty
                        <li>{!! \Webilia\UI\Notice::render(array_merge(['tone' => 'warning', 'message_html' => wp_kses_post(esc_html__('No available sessions were found for this option.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => esc_html__('Dismiss notice', 'daytidy')], ['dismissible' => false])) !!}</li>
                    @endforelse
                    </ul>
                </fieldset>
            </li>
        @endforeach
    </ul>
</div>
