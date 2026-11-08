<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-view-shortcode-card">
    @if ($shortcode)
        {!! \DayTidy\Form::copyableCode([
            'value' => $shortcode,
            'copy_label' => esc_html__('Copy shortcode', 'daytidy'),
        ]) !!}
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--xs', 'admin') }}">{{ esc_html__('Place this shortcode on any page where you want to display filtered offerings using the selected view and style.', 'daytidy') }}</p>
    @else
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--xs', 'admin') }}">{{ esc_html__('Save this view to generate its shortcode.', 'daytidy') }}</p>
    @endif
</div>
