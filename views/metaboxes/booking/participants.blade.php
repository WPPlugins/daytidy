<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-booking-options daytidy-booking-participants-panel" data-offering-id="{{ $post_id }}">

    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('Participants', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Review the people included in this booking and their submitted details.', 'daytidy') }}</p>
    </div>
    <div class="daytidy-booking-participants-grid">
        @foreach ($participants as $participant)
            <div class="wui-card daytidy-booking-participant-card">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug"><span class="daytidy-booking-participant-badge" aria-hidden="true">#{{ $loop->iteration }}</span>{{ sprintf(esc_html__('Participant #%s', 'daytidy'), $loop->iteration) }}</h3>
                <div class="daytidy-booking-fields-display">
                    @foreach ($participant as $field)
                        @continue($field['type'] !== 'separator' && !$field['value'])
                        <div class="daytidy-booking-fields-display-{{ $field['type'] }}">
                            <div class="daytidy-booking-fields-display-label {{ \DayTidy\Html::get_daytidy_class('description--field-label', 'admin') }}">{!! $field['label'] !!}</div>
                            <div class="daytidy-booking-fields-display-value {{ \DayTidy\Html::get_daytidy_class('description--md', 'admin') }} daytidy-text-neutral-800">
                                {!! is_array($field['value']) ? implode(', ', $field['value']) : $field['value'] !!}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    @php(do_action('DayTidy/A__views/metaboxes/booking/participants__default', $booking, $post_id))

</div>
