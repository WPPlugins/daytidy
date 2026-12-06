<?php defined('ABSPATH') || exit; ?>

@php
    $display = $config['display']['common'] ?? [];
    $url = (string) ($item['url'] ?? '');
    $has_url = $url !== '';
    $target = $item['target'] ?? '_self';
    $rel = $target === '_blank' ? ' rel="noopener"' : '';
    $is_grid = ($config['type'] ?? '') === 'grid';
    $is_list = ($config['type'] ?? '') === 'list';
    $title = html_entity_decode((string) ($item['title'] ?? ''), ENT_QUOTES | ENT_HTML5, get_bloginfo('charset') ?: 'UTF-8');
@endphp

<article class="wui-card daytidy-view-item">
    @if (!empty($display['show_image']) && !empty($item['image']))
        @if ($has_url)
            <a class="daytidy-view-item-image" href="{!! esc_url($url) !!}" target="{{ esc_attr($target) }}"{!! $rel !!}>
                <img src="{{ esc_url($item['image']) }}" alt="{!! esc_attr($title) !!}">
            </a>
        @else
            <div class="daytidy-view-item-image">
                <img src="{{ esc_url($item['image']) }}" alt="{!! esc_attr($title) !!}">
            </div>
        @endif
    @endif

    @if (($is_grid || $is_list) && !empty($display['show_image']) && empty($item['image']))
        <div class="daytidy-view-item-image daytidy-view-item-image--placeholder" aria-hidden="true"></div>
    @endif

    <div class="daytidy-view-item-body">
        @if ($is_list)
            <div class="daytidy-view-item-copy">
        @endif

        @if (!empty($display['show_datetime']))
            <div class="daytidy-view-item-date">{!! esc_html($item['datetime']) !!}</div>
        @endif

        @if (!empty($display['show_title']) || (($is_grid || $is_list) && !empty($display['show_taxonomies']) && !empty($item['type_label'])))
            <div class="daytidy-view-item-heading">
                @if (!empty($display['show_title']))
                    <h3 class="daytidy-view-item-title {{ \DayTidy\Html::get_daytidy_class($is_grid ? 'title--lg' : 'title--sm', 'fe') }}">
                        @if ($has_url)
                            <a class="daytidy-view-item-title-link" href="{!! esc_url($url) !!}" target="{{ esc_attr($target) }}"{!! $rel !!}>{!! esc_html($title) !!}</a>
                        @else
                            <span class="daytidy-view-item-title">{!! esc_html($title) !!}</span>
                        @endif
                    </h3>
                @endif
                @if (($is_grid || $is_list) && !empty($display['show_taxonomies']) && !empty($item['type_label']))
                    <div class="daytidy-view-item-taxonomies">
                        <span class="wui-badge">{!! esc_html($item['type_label']) !!}</span>
                    </div>
                @endif
            </div>
        @endif

        @if ($is_grid)
            <div class="daytidy-view-item-details">
        @endif

        @if (!empty($display['show_excerpt']) && !empty($item['excerpt']))
            <p class="daytidy-view-item-excerpt {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'fe') }}">{!! esc_html($item['excerpt']) !!}</p>
        @endif

        @if (!$is_grid && !$is_list && !empty($display['show_taxonomies']) && !empty($item['taxonomies']))
            <div class="daytidy-view-item-taxonomies">
                @foreach ($item['taxonomies'] as $terms)
                    @foreach ($terms as $term)
                        <span class="wui-badge">{!! esc_html($term) !!}</span>
                    @endforeach
                @endforeach
            </div>
        @endif

        @if (!empty($display['show_offering_data']) && !empty($item['offering_data']))
            <dl class="daytidy-view-item-offering-data">
                @foreach ($item['offering_data'] as $data)
                    <div>
                        <dt class="daytidy-view-item-offering-data-label">{!! esc_html($data['label']) !!}</dt>
                        <dd class="daytidy-view-item-offering-data-value">{!! esc_html($data['value']) !!}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @if ($is_grid)
            </div>
        @endif

        @if ($is_list)
            </div>
        @endif

        @if (!empty($display['show_action']) && $has_url)
            <a class="{{ ($is_grid || $is_list) ? \DayTidy\Html::get_daytidy_class(['button', 'button--secondary'], 'fe') : 'wui-button wui-button--secondary' }} daytidy-view-item-action" href="{!! esc_url($url) !!}" target="{{ esc_attr($target) }}"{!! $rel !!}>
                {!! esc_html($item['action_label'] ?? \DayTidy\DisplayViews\CardCtaLabel::default()) !!}
            </a>
        @endif
    </div>
</article>
