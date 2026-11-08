<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-accordion-wrapper {{ \DayTidy\Html::get_daytidy_class('accordion-wrapper') }}">
    <ul class="daytidy-ul">
        @foreach ($items as $item)
        @php
            $open = !empty($item['open']);
            $content_id = wp_unique_id('daytidy-accordion-content-');
        @endphp
        <li class="{{ \DayTidy\Html::get_daytidy_class('accordion') }}">
            <button type="button" class="daytidy-accordion-title {{ \DayTidy\Html::get_daytidy_class(['accordion-header', 'accordion-title']) }} {{ esc_attr($item['title_class'] ?? '') }}" aria-controls="{{ esc_attr($content_id) }}" aria-expanded="{{ $open ? 'true' : 'false' }}">{!! $item['title'] !!}<span class="{{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s"></span></span></span></button>
            <div id="{{ esc_attr($content_id) }}" class="daytidy-accordion-content {{ $open ? 'daytidy-is-visible' : '' }} {{ \DayTidy\Html::get_daytidy_class('accordion-content') }}" aria-hidden="{{ $open ? 'false' : 'true' }}">
                <div class="daytidy-form-stack">{!! $item['content'] !!}</div>
            </div>
        </li>
        @endforeach
    </ul>
</div>
