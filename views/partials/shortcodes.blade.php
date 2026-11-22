<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-stack daytidy-stack-md">
    @foreach ($shortcodes as $entry)
        <section class="daytidy-stack daytidy-stack-sm">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }}">{{ $entry['label'] }}</h3>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ $entry['description'] }}</p>
            {!! \DayTidy\Form::copyableCode([
                'value' => $entry['shortcode'],
                'copy_label' => __('Copy shortcode', 'daytidy') . ': ' . $entry['label'],
            ]) !!}
        </section>
    @endforeach
</div>
