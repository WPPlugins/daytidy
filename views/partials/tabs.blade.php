<?php defined('ABSPATH') || exit; ?>

<h2 class="nav-tab-wrapper">
    @foreach ($tabs as $tab)
    <a
        class="nav-tab {{ $selected === $tab['key'] ? 'nav-tab-active' : '' }}"
        href="{{ $tab['key'] ? add_query_arg('tab', $tab['key'], $url) : $url }}"
    >
        @include('partials.tab-icon', ['icon' => $tab['icon'] ?? '', 'key' => $tab['key'] ?? ''])
        <span class="daytidy-tab-label">{{ esc_html($tab['label']) }}</span>
    </a>
    @endforeach
</h2>
