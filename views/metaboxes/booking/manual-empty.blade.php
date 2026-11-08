<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-empty-state daytidy-manual-booking-empty {{ \DayTidy\Html::get_daytidy_class('empty-state', 'admin') }}">
    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('No offering selected', 'daytidy') }}</h3>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Search and select an offering to load its sessions, options, booking fields, and payment choices.', 'daytidy') }}</p>
</div>
