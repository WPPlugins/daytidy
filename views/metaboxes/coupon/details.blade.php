<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox daytidy-metabox-stuck">

    <ul class="daytidy-vertical-tabs {{ \DayTidy\Html::get_daytidy_class('vertical-tabs', 'admin') }}">
        @foreach ($tabs['tabs'] as $tab)
        <li>
            <a
                class="daytidy-vertical-tab daytidy-vertical-tab-{{ esc_attr(sanitize_html_class($tab['key'])) }} {{ $tabs['selected'] === $tab['key'] ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}"
                href="#daytidy_interactive_details_content_{{ $tab['key'] }}"
            >
                @include('partials.tab-icon', ['icon' => $tab['icon'] ?? '', 'key' => $tab['key'] ?? ''])
                {!! $tab['label'] !!}
            </a>
        </li>
        @endforeach
    </ul>

    <div class="daytidy-vertical-tab-contents-wrapper {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents-wrapper', 'admin') }}">
        @php($tab_descriptions = [
            'discount' => __('Set the coupon discount and how it is calculated.', 'daytidy'),
            'restrictions' => __('Limit when and where this coupon can be used.', 'daytidy'),
        ])
        @foreach ($tabs['tabs'] as $tab)
        <div
            class="daytidy-vertical-tab-contents {{ $tabs['selected'] === $tab['key'] ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}"
            id="daytidy_interactive_details_content_{{ $tab['key'] }}"
            aria-hidden="{{ $tabs['selected'] === $tab['key'] ? 'false' : 'true' }}"
        >
            <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html(wp_strip_all_tags((string) $tab['label'])) }}</h3>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html($tab['description'] ?? $tab_descriptions[$tab['key']] ?? __('Configure this coupon section.', 'daytidy')) }}</p>
            </div>
            {!! call_user_func_array($tab['callback'], ['post_id' => $post_id]) !!}
        </div>
        @endforeach
    </div>

</div>
