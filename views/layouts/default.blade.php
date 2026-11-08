<?php defined('ABSPATH') || exit; ?>

<hr class="wp-header-end">
<div class="wrap wui daytidy-ui daytidy-wrap {{ esc_attr($wrap_class ?? '') }}">
    @php
        do_action('DayTidy/A__views/layouts/default__after_header');
    @endphp
    <main class="{{ \DayTidy\Html::get_daytidy_class('main') }}">@yield('content')</main>
</div>
