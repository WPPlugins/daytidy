<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-fe-ui daytidy-single-offering daytidy-single-offering-style2{{ $has_booking ? ' daytidy-single-offering--booking-layout' : '' }}{{ !empty($sticky_sidebar) ? ' daytidy-single-offering--sticky-sidebar' : '' }}"
    data-daytidy-single-offering="{{ esc_attr($context->offeringId()) }}"
>
    @if (isset($elements['title']) || $summary !== '')
        <div class="daytidy-single-offering-zone daytidy-single-offering-zone-header">
            @if (isset($elements['title']))
                <div class="daytidy-single-offering-title-row">
                    {!! $elements['title'] !!}
                    @if ($taxonomy_terms['labels'])
                        <ul class="daytidy-single-offering-labels" aria-label="{{ esc_attr__('Offering labels', 'daytidy') }}">
                            @foreach ($taxonomy_terms['labels'] as $label)
                                <li class="daytidy-single-offering-label"><span class="wui-badge">{{ $label }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
            @if ($summary !== '')
                <p class="{{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }} daytidy-text-content-muted daytidy-single-offering-summary">{{ $summary }}</p>
            @endif
        </div>
    @endif

    @if ($has_overview || $has_booking)
        <div class="daytidy-single-offering-layout{{ $has_overview ? '' : ' daytidy-single-offering-layout--booking-only' }}">
            @if ($has_overview)
                <div class="daytidy-single-offering-zone daytidy-single-offering-zone-overview">
                    @if (isset($elements['featured_image']))
                        {!! $elements['featured_image'] !!}
                    @endif
                    @if (isset($elements['content']))
                        <div class="{{ \DayTidy\Html::get_daytidy_class('surface', 'fe') }} {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }} daytidy-single-offering-about">
                            <h2 class="daytidy-single-offering-card-title {{ \DayTidy\Html::get_daytidy_class('heading-2', 'fe') }}">{{ $content_heading }}</h2>
                            @if ($taxonomy_terms['categories'])
                                <ul class="daytidy-single-offering-categories" aria-label="{{ esc_attr__('Offering categories', 'daytidy') }}">
                                    @foreach ($taxonomy_terms['categories'] as $category)
                                        <li class="daytidy-single-offering-category">{{ $category }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            {!! $elements['content'] !!}
                            @if ($taxonomy_terms['tags'])
                                <ul class="daytidy-single-offering-tags" aria-label="{{ esc_attr__('Offering tags', 'daytidy') }}">
                                    @foreach ($taxonomy_terms['tags'] as $tag)
                                        <li class="daytidy-single-offering-tag">{{ $tag }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                    @if ($overview_cards)
                        <div class="daytidy-single-offering-zone daytidy-single-offering-zone-supporting">
                            @foreach ($overview_cards as $key => $element)
                                @if ($key === 'schedule_and_pricing')
                                    <div class="{{ \DayTidy\Html::get_daytidy_class('surface', 'fe') }} {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }} daytidy-single-offering-supporting-card daytidy-single-offering-schedule-pricing">
                                        @if ($schedule_pricing_heading !== '')
                                            <h2 class="daytidy-single-offering-card-title {{ \DayTidy\Html::get_daytidy_class('heading-2', 'fe') }}">{{ $schedule_pricing_heading }}</h2>
                                        @endif
                                        @if ($schedule_heading !== '')
                                            <h2 class="daytidy-single-offering-card-title {{ \DayTidy\Html::get_daytidy_class('heading-2', 'fe') }}">{{ $schedule_heading }}</h2>
                                        @endif
                                        @if (isset($schedule_and_pricing['schedule']))
                                            {!! $schedule_and_pricing['schedule'] !!}
                                        @endif
                                        @if ($pricing_heading !== '')
                                            <h2 class="daytidy-single-offering-card-title {{ \DayTidy\Html::get_daytidy_class('heading-2', 'fe') }}">{{ $pricing_heading }}</h2>
                                        @endif
                                        @if ($has_pricing)
                                            <div class="daytidy-single-offering-price-row">
                                                <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon wui-icon--ticket daytidy-fe-icon"></i></span>
                                                <div class="daytidy-single-offering-price-content">
                                                    <h3 class="daytidy-single-offering-price-label">{{ esc_html__('Cost', 'daytidy') }}</h3>
                                                    @if (isset($schedule_and_pricing['cost']) || $pricing_options)
                                                        <ul class="{{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }} daytidy-single-offering-pricing-options">
                                                            @if (isset($schedule_and_pricing['cost']))
                                                                <li class="daytidy-single-offering-pricing-option"><span class="daytidy-single-offering-offering-cost-title">{{ $offering_cost_title }}</span> <span class="daytidy-single-offering-option-separator" aria-hidden="true">:</span> <span class="daytidy-single-offering-pricing-option-value">{!! $schedule_and_pricing['cost'] !!}</span></li>
                                                            @endif
                                                            @foreach ($pricing_options as $option)
                                                                <li class="daytidy-single-offering-pricing-option"><span class="daytidy-single-offering-pricing-option-title">{{ $option['title'] }}</span> <span class="daytidy-single-offering-option-separator" aria-hidden="true">:</span> <span class="daytidy-single-offering-pricing-option-value">{{ $option['price'] }}</span></li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="{{ \DayTidy\Html::get_daytidy_class('surface', 'fe') }} {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }} daytidy-single-offering-supporting-card daytidy-single-offering-supporting-card--{{ esc_attr(str_replace('_', '-', $key)) }}">
                                        {!! $element !!}
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            @if ($has_booking)
                <div class="daytidy-single-offering-zone daytidy-single-offering-zone-action">
                    {!! $elements['booking'] !!}
                </div>
            @endif
        </div>
    @endif
</div>
