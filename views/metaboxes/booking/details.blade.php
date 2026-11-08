<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox daytidy-metabox-stuck daytidy-booking-details-layout">

    <ul class="daytidy-vertical-tabs daytidy-booking-details-tabs {{ \DayTidy\Html::get_daytidy_class('vertical-tabs', 'admin') }}">
        @foreach ($tabs['tabs'] as $tab)
        <li>
            <a
                class="daytidy-vertical-tab daytidy-booking-details-tab daytidy-booking-details-tab-{{ esc_attr(sanitize_html_class($tab['key'])) }} {{ $tabs['selected'] === $tab['key'] ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}"
                href="#daytidy_interactive_details_content_{{ $tab['key'] }}"
            >
                @include('partials.tab-icon', ['icon' => $tab['icon'] ?? '', 'key' => $tab['key'] ?? ''])
                {!! $tab['label'] !!}
            </a>
        </li>
        @endforeach
    </ul>

    <div class="daytidy-vertical-tab-contents-wrapper daytidy-booking-details-contents-wrapper {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents-wrapper', 'admin') }}">
        @foreach ($tabs['tabs'] as $tab)
        <div
            class="daytidy-vertical-tab-contents daytidy-booking-details-content daytidy-booking-details-content-{{ esc_attr(sanitize_html_class($tab['key'])) }} {{ $tabs['selected'] === $tab['key'] ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}"
            id="daytidy_interactive_details_content_{{ $tab['key'] }}"
            aria-hidden="{{ $tabs['selected'] === $tab['key'] ? 'false' : 'true' }}"
        >
            @if ($tab['key'] === 'data' || $tab['key'] === 'reschedule')
                <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
                    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ $tab['key'] === 'data' ? esc_html__('Booking Data', 'daytidy') : esc_html__('Reschedule', 'daytidy') }}</h3>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ $tab['key'] === 'data' ? esc_html__('Review the booking status, schedule, and selected options.', 'daytidy') : esc_html__('Choose a new date and time for this booking.', 'daytidy') }}</p>
                </div>
            @endif
            {!! call_user_func_array($tab['callback'], ['post_id' => $post_id]) !!}
        </div>
        @endforeach
    </div>

</div>
