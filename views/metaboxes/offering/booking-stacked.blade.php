<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-dashboard-booking-sections wui-stack daytidy-stack-lg">
    @foreach ($tabs['tabs'] as $tab)
        @php
            $descriptions = [
                'offering_options' => __('Create ticket options, prices and availability.', 'daytidy'),
                'booking_options' => __('Set the booking method and automatic confirmation.', 'daytidy'),
                'booking_forms' => __('Configure booking and participant fields.', 'daytidy'),
            ];
        @endphp
        <details class="daytidy-fe-accordion daytidy-fe-dashboard-editor-accordion">
            <summary class="daytidy-fe-accordion-header">
                <span class="daytidy-fe-dashboard-editor-accordion-copy">
                    <span class="daytidy-fe-dashboard-editor-accordion-title">{!! \DayTidy\Kses::element($tab['label']) !!}</span>
                    @if (isset($descriptions[$tab['key']]))
                        <span class="daytidy-fe-dashboard-editor-accordion-description">{{ esc_html($descriptions[$tab['key']]) }}</span>
                    @endif
                </span>
                <span class="daytidy-fe-accordion-indicator wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon daytidy-fe-icon wui-icon--down-arrow-s"></i></span>
            </summary>
            <div class="daytidy-fe-accordion-body">
                {!! call_user_func_array($tab['callback'], ['post_id' => $post_id]) !!}
            </div>
        </details>
    @endforeach
</div>
