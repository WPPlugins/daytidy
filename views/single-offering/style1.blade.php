<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-fe-ui daytidy-single-offering daytidy-single-offering-style1"
    data-daytidy-single-offering="{{ esc_attr($context->offeringId()) }}"
>
    @foreach ($elements as $key => $element)
        @php
            $key_class = sanitize_html_class(str_replace('_', '-', $key));
            $wrapper_classes = ['daytidy-single-offering-ordered-element', 'daytidy-single-offering-ordered-element--' . $key_class];
            if ($key === 'title') array_push($wrapper_classes, 'daytidy-single-offering-zone', 'daytidy-single-offering-zone-header');
            if ($key === 'booking') array_push($wrapper_classes, 'daytidy-single-offering-zone', 'daytidy-single-offering-zone-action');
            if ($key === 'content') array_push($wrapper_classes, \DayTidy\Html::get_daytidy_class('surface', 'fe'), \DayTidy\Html::get_daytidy_class('body-md', 'fe'), 'daytidy-single-offering-about');
            if (!in_array($key, ['title', 'featured_image', 'content', 'booking'], true)) array_push($wrapper_classes, \DayTidy\Html::get_daytidy_class('surface', 'fe'), \DayTidy\Html::get_daytidy_class('body-md', 'fe'), 'daytidy-single-offering-supporting-card', 'daytidy-single-offering-supporting-card--' . $key_class);
            if (in_array($key, ['schedule', 'cost'], true)) $wrapper_classes[] = 'daytidy-single-offering-schedule-pricing';
        @endphp
        <div class="{{ esc_attr(implode(' ', $wrapper_classes)) }}">
            @if ($key === 'content')
                <h2 class="daytidy-single-offering-card-title {{ \DayTidy\Html::get_daytidy_class('heading-2', 'fe') }}">{{ $content_heading }}</h2>
                {!! $element !!}
            @elseif ($key === 'schedule')
                <h2 class="daytidy-single-offering-card-title {{ \DayTidy\Html::get_daytidy_class('heading-2', 'fe') }}">{{ $section_headings['schedule'] }}</h2>
                {!! $element !!}
            @elseif ($key === 'cost')
                <h2 class="daytidy-single-offering-card-title {{ \DayTidy\Html::get_daytidy_class('heading-2', 'fe') }}">{{ $section_headings['cost'] }}</h2>
                <div class="daytidy-single-offering-price-row">
                    <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon wui-icon--ticket daytidy-fe-icon"></i></span>
                    <div class="daytidy-single-offering-price-content">
                        <h3 class="daytidy-single-offering-price-label">{{ esc_html__('Cost', 'daytidy') }}</h3>
                        <ul class="{{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }} daytidy-single-offering-pricing-options">
                            @if ($element !== '')
                                <li class="daytidy-single-offering-pricing-option"><span class="daytidy-single-offering-offering-cost-title">{{ $offering_cost_title }}</span> <span class="daytidy-single-offering-option-separator" aria-hidden="true">:</span> <span class="daytidy-single-offering-pricing-option-value">{!! $element !!}</span></li>
                            @endif
                            @foreach ($pricing_options as $option)
                                <li class="daytidy-single-offering-pricing-option"><span class="daytidy-single-offering-pricing-option-title">{{ $option['title'] }}</span> <span class="daytidy-single-offering-option-separator" aria-hidden="true">:</span> <span class="daytidy-single-offering-pricing-option-value">{{ $option['price'] }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @elseif ($key === 'title')
                <div class="daytidy-single-offering-title-row">{!! $element !!}</div>
                @if ($summary !== '')
                    <p class="{{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }} daytidy-text-content-muted daytidy-single-offering-summary">{{ $summary }}</p>
                @endif
            @else
                {!! $element !!}
            @endif
        </div>
    @endforeach
</div>
