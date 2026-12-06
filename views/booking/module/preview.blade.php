<?php defined('ABSPATH') || exit; ?>

@php($step_text = esc_html(wp_strip_all_tags($step_label)))

<div class="wui daytidy-ui daytidy-booking-module daytidy-booking-module-preview {{ $form_only ? 'daytidy-booking-module--form' : 'wui-card' }} {{ $show_intro ? '' : 'daytidy-booking-module--no-intro' }} {{ $progress_class }} wui-stack {{ sanitize_html_class('daytidy-booking-' . str_replace('_', '-', $method)) }}">
    <div class="daytidy-form-stack daytidy-booking-step-layout">
        {!! $progress_bar !!}
        <div class="daytidy-booking-step-content daytidy-form-stack">
            @if ($show_intro)
                <div class="daytidy-booking-step-intro">
                    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! $step_text !!}</h3>
                </div>
            @endif
            @if ($options)
                <ul class="daytidy-ul daytidy-booking-options-list">
                    @foreach ($options as $title)
                        <li class="daytidy-booking-option"><strong>{!! esc_html($title) !!}</strong></li>
                    @endforeach
                </ul>
            @else
                <p>{!! $step_text !!}</p>
            @endif
            <div><span class="wp-element-button" aria-hidden="true">{!! esc_html__('Continue', 'daytidy') !!}</span></div>
        </div>
    </div>
</div>
