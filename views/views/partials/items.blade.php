<?php defined('ABSPATH') || exit; ?>

@if (count($items))
    @foreach ($items as $item)
        @include('views.partials.item', ['item' => $item, 'config' => $config])
    @endforeach
@else
    <div class="daytidy-empty-state">
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'fe') }}">{!! esc_html__('No offerings found.', 'daytidy') !!}</p>
    </div>
@endif
