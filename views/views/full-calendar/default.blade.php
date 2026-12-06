<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-fe-ui daytidy-view daytidy-view-full-calendar daytidy-view-style-{{ esc_attr($config['style'] ?? 'default') }}"
    data-daytidy-full-calendar
    data-daytidy-view-id="{{ esc_attr($view_id) }}"
    data-daytidy-view-action="{{ esc_attr($action ?? 'daytidy-view-calendar-offerings') }}"
    data-daytidy-view-nonce="{{ esc_attr($nonce) }}"
    data-daytidy-calendar-options="{!! esc_attr(wp_json_encode($options)) !!}"
>
    <div class="daytidy-view-calendar-card">
        <div class="daytidy-view-calendar" data-daytidy-calendar-root></div>
    </div>
</div>
