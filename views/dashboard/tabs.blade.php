<?php defined('ABSPATH') || exit; ?>
<ul class="daytidy-dashboard-tabs daytidy-fe-dashboard-tabs">
    @foreach ($tabs as $key => $tab)
        <li id="{{ esc_attr($tab['id']) }}">
            <a class="daytidy-fe-dashboard-tab {{ $dashboard->mode === $key ? 'daytidy-is-active' : '' }}" href="{!! esc_url($tab['url']) !!}" target="{{ esc_attr(\Webilia\WP\Helpers\Arr::ternary($tab, 'target', '_self')) }}" @if ($dashboard->mode === $key) aria-current="page" @endif>
                <span class="wui daytidy-icon-scope" aria-hidden="true"><i class="{{ esc_attr($tab['icon'] ?? 'wui-icon wui-icon--right-arrow') }} daytidy-fe-icon"></i></span>
                <span class="daytidy-fe-dashboard-nav-label">{{ $tab['label'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
