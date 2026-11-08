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
        @foreach ($tabs['tabs'] as $tab)
        <div
            class="daytidy-vertical-tab-contents {{ $tabs['selected'] === $tab['key'] ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}"
            id="daytidy_interactive_details_content_{{ $tab['key'] }}"
            aria-hidden="{{ $tabs['selected'] === $tab['key'] ? 'false' : 'true' }}"
        >
            {!! call_user_func_array($tab['callback'], ['post_id' => $post_id]) !!}
        </div>
        @endforeach
    </div>

</div>
