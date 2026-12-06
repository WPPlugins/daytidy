<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-fe-ui daytidy-view daytidy-view-grid daytidy-view-style-{{ esc_attr($config['style'] ?? 'default') }}"
    style="--daytidy-view-grid-columns: {{ esc_attr($config['display']['grid']['columns'] ?? 3) }}; --daytidy-view-image-ratio: {{ esc_attr($config['display']['grid']['image_ratio'] ?? '16/9') }};"
    data-daytidy-view
    data-daytidy-view-id="{{ esc_attr($view_id) }}"
    data-daytidy-view-type="grid"
    data-daytidy-view-action="{{ esc_attr($action ?? 'daytidy-view-items') }}"
    data-daytidy-view-nonce="{{ esc_attr($nonce) }}"
    data-daytidy-view-cursor="{{ esc_attr($next_cursor) }}"
    data-daytidy-view-has-more="{{ $has_more ? 1 : 0 }}"
    data-daytidy-view-pagination="{{ esc_attr($config['pagination']['method'] ?? 'load_more') }}"
>
    <div class="daytidy-view-items" data-daytidy-view-items>
        @include('views.partials.items', ['items' => $items, 'config' => $config])
    </div>

    @if ($has_more)
        <div class="daytidy-view-pagination">
            <button type="button" class="{{ \DayTidy\Html::get_daytidy_class(['button', 'button--primary'], 'fe') }}" data-daytidy-view-load-more>
                {!! esc_html__('Load More', 'daytidy') !!}
            </button>
        </div>
        <div class="daytidy-view-infinite-sentinel" data-daytidy-view-sentinel aria-hidden="true"></div>
    @endif
</div>
