<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-schedule-picker daytidy-stack"
    data-daytidy-schedule-picker
    data-daytidy-schedule-picker-action="{{ esc_attr($action) }}"
    data-daytidy-schedule-picker-month="{{ esc_attr($month->format('Y-m')) }}"
    data-daytidy-schedule-picker-next-month="{{ esc_attr($next_month) }}"
    data-daytidy-schedule-picker-month-name="{{ esc_attr($month_name) }}"
    data-daytidy-schedule-picker-multiple="{{ $multiple ? '1' : '0' }}"
    data-daytidy-schedule-picker-compact-time-labels="{{ $compact_time_labels ? '1' : '0' }}"
    data-daytidy-icon-class="{{ esc_attr($icon_class) }}"
    data-daytidy-schedule-picker-title-class="{!! esc_attr($title_class) !!}"
    data-daytidy-schedule-picker-input-name="{{ esc_attr($input_name) }}"
    data-daytidy-schedule-picker-date-name="{{ esc_attr($date_name) }}"
    data-daytidy-schedule-picker-time-name="{{ esc_attr($time_name) }}"
    data-daytidy-schedule-picker-data="{!! esc_attr(wp_json_encode([
        'days' => $days,
        'options' => $session_options ?? [],
        'selected_summary' => $selected_summary,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) !!}"
>
    <div class="daytidy-schedule-picker-header daytidy-cluster">
        @if ($previous_enabled)
            <button
                type="button"
                class="wui-button--icon wui-button--tertiary wui-button"
                data-daytidy-schedule-picker-prev
                aria-label="{{ esc_attr__('Previous month', 'daytidy') }}"
            ><span class="wui daytidy-icon-scope"><span class="wui-icon {{ esc_attr($icon_class) }} wui-icon--move-left daytidy-dir-flip" aria-hidden="true"></span></span></button>
        @else
            <span class="daytidy-schedule-picker-navigation-placeholder" aria-hidden="true"></span>
        @endif
        <h3 class="daytidy-schedule-picker-title">{{ esc_html($month_label) }}</h3>
        <button
            type="button"
            class="wui-button--icon wui-button--tertiary wui-button"
            data-daytidy-schedule-picker-next
            aria-label="{{ esc_attr__('Next month', 'daytidy') }}"
            {{ $next_enabled ? '' : 'disabled aria-disabled="true"' }}
        ><span class="wui daytidy-icon-scope"><span class="wui-icon {{ esc_attr($icon_class) }} wui-icon--right-arrow daytidy-dir-flip" aria-hidden="true"></span></span></button>
    </div>

    <div class="daytidy-schedule-picker-calendar" role="grid" aria-label="{{ esc_attr($month_label) }}">
        @foreach ($weekdays as $weekday)
            <div class="daytidy-schedule-picker-weekday" role="columnheader">{{ esc_html($weekday) }}</div>
        @endforeach
        @foreach ($weeks as $week)
            @foreach ($week as $day)
                @if (!$day['current'] || $day['hidden'])
                    <div class="daytidy-schedule-picker-day daytidy-schedule-picker-day-empty" role="gridcell" aria-hidden="true"></div>
                @elseif (!$day['available'])
                    <div class="daytidy-schedule-picker-day daytidy-schedule-picker-day-disabled{{ $day['today'] ? ' daytidy-is-today' : '' }}" @if ($day['today']) aria-current="date" @endif role="gridcell" aria-label="{{ esc_attr(sprintf(__('%s, no sessions available', 'daytidy'), $day['label'])) }}">
                        <span class="daytidy-schedule-picker-day-number">{{ esc_html($day['number']) }}</span>
                        @if ($day['today'])
                            <span class="daytidy-schedule-picker-today-label">{{ esc_html__('Today', 'daytidy') }}</span>
                        @endif
                    </div>
                @else
                    <button
                        type="button"
                        class="daytidy-schedule-picker-day{{ $day['selected'] ? ' daytidy-is-selected' : '' }}{{ $day['today'] ? ' daytidy-is-today' : '' }}"
                        @if ($day['today']) aria-current="date" @endif
                        data-daytidy-schedule-picker-day="{{ esc_attr($day['date']) }}"
                        role="gridcell"
                        aria-pressed="{{ $day['selected'] ? 'true' : 'false' }}"
                        aria-label="{{ esc_attr(sprintf(_n('%1$s, %2$d session available', '%1$s, %2$d sessions available', $day['count'], 'daytidy'), $day['label'], $day['count'])) }}"
                    >
                        <span class="daytidy-schedule-picker-day-number">{{ esc_html($day['number']) }}</span>
                        @if ($day['today'])
                            <span class="daytidy-schedule-picker-today-label">{{ esc_html__('Today', 'daytidy') }}</span>
                        @endif
                        <span class="daytidy-schedule-picker-dots" aria-hidden="true">
                            <i></i>
                        </span>
                    </button>
                @endif
            @endforeach
        @endforeach
    </div>

    <div class="daytidy-schedule-picker-slots" data-daytidy-schedule-picker-slots aria-live="polite">
        @if ($selected_date && isset($days[$selected_date]))
            <h4 class="daytidy-schedule-picker-slots-title {!! esc_attr($title_class) !!}">{{ esc_html($compact_time_labels ? $days[$selected_date]['time_heading'] : $days[$selected_date]['label']) }}</h4>
            <div class="daytidy-cluster daytidy-schedule-picker-slot-list">
                @foreach ($days[$selected_date]['sessions'] as $session)
                    <div class="daytidy-schedule-picker-slot-item">
                        <button
                            type="button"
                            class="daytidy-schedule-picker-slot{{ $session['selected'] ? ' daytidy-is-selected' : '' }}"
                            data-daytidy-schedule-picker-slot="{{ esc_attr($session['value']) }}"
                            data-daytidy-schedule-picker-slot-date="{{ esc_attr($session['date']) }}"
                            data-daytidy-schedule-picker-slot-time="{{ esc_attr($session['time']) }}"
                            aria-pressed="{{ $session['selected'] ? 'true' : 'false' }}"
                            aria-label="{{ esc_attr($session['label']) }}"
                        ><span class="daytidy-schedule-picker-checkbox" aria-hidden="true"></span><span class="daytidy-schedule-picker-slot-label">{{ esc_html($compact_time_labels ? $session['time_label'] : $session['label']) }}</span></button>
                    </div>
                @endforeach
            </div>
        @else
            {!! \DayTidy\EmptyState::info(esc_html__('No sessions are available in this month.', 'daytidy')) !!}
        @endif
    </div>

    <div class="daytidy-schedule-picker-inputs" data-daytidy-schedule-picker-inputs>
        @if ($date_name && $time_name)
            @php($selected_slot = null)
            @foreach ($days as $day)
                @foreach ($day['sessions'] as $session)
                    @if ($session['selected']) @php($selected_slot = $session) @break(2) @endif
                @endforeach
            @endforeach
            <input type="hidden" name="{!! esc_attr($date_name) !!}" value="{!! esc_attr($selected_slot['date'] ?? '') !!}">
            <input type="hidden" name="{!! esc_attr($time_name) !!}" value="{!! esc_attr($selected_slot['time'] ?? '') !!}">
        @elseif ($input_name)
            @if (count($selected))
                @foreach ($selected as $value)
                    <input type="hidden" name="{!! esc_attr($input_name) !!}" value="{!! esc_attr($value) !!}">
                @endforeach
            @else
                <input type="hidden" name="{!! esc_attr($input_name) !!}" value="">
            @endif
        @endif
        @if ($month_name)
            <input type="hidden" name="{!! esc_attr($month_name) !!}" value="{!! esc_attr($month->format('Y-m')) !!}">
        @endif
    </div>
    @if ($multiple)
        <div class="daytidy-schedule-picker-summary daytidy-stack" data-daytidy-schedule-picker-summary
            data-daytidy-selected-summary-label="{{ esc_attr__('selected sessions · Uncheck to remove', 'daytidy') }}"
            data-daytidy-remove-session-label="{{ esc_attr__('Remove selected session', 'daytidy') }}">
            @if (count($selected))
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--xs', 'fe') }}">{{ count($selected) }} {{ esc_html__('selected sessions · Uncheck to remove', 'daytidy') }}</p>
            @endif
            @foreach ($selected as $value)
                <div class="daytidy-schedule-picker-selected-session">
                    <span class="wui daytidy-icon-scope"><i class="daytidy-schedule-picker-selected-session-icon daytidy-schedule-picker-selected-session-remove wui-icon {{ esc_attr($icon_class) }} wui-icon--delete" data-daytidy-schedule-picker-remove="{{ esc_attr($value) }}" role="button" tabindex="0" aria-label="{{ esc_attr__('Remove selected session', 'daytidy') . ': ' . ($selected_summary[$value] ?? $value) }}"></i></span>
                    <span class="daytidy-schedule-picker-selected-session-label">{{ esc_html($selected_summary[$value] ?? $value) }}</span>
                </div>
            @endforeach
        </div>
    @endif
    <div class="daytidy-schedule-picker-message" data-daytidy-schedule-picker-message aria-live="polite"></div>
</div>
