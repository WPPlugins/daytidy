<?php defined('ABSPATH') || exit; ?>

<div
    class="wui daytidy-ui daytidy-metabox-agenda"
    data-offering-id="{{ $post_id }}"
    data-next-day="{{ count($agenda) }}"
>
    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Offering Agenda', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Plan the activities and timing for each day of this offering.', 'daytidy') }}</p>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-10">
            <p class="description {{ \DayTidy\Html::get_daytidy_class('description--md') }}">{{ __('You can create a single-day or multi-day agenda. Start by adding days to your agenda.', 'daytidy') }}</p>
        </div>
        <div class="daytidy-col-2 daytidy-text-end">
            {!! \DayTidy\Forms\Tags\Button::html([
                'label' => esc_html__('Add Day', 'daytidy'),
                'class' => 'wui-button daytidy-button wui-button--secondary daytidy-button--secondary daytidy-agenda-add-day-button'
            ]) !!}
        </div>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-12">
            @if (count($agenda))
                <div class="daytidy-agenda-wrapper">
                    @foreach ($agenda as $day_id => $day)
                        @include('partials.agenda.day', ['day_id' => $day_id, 'day' => $day])
                    @endforeach
                </div>
            @else
                <div class="daytidy-agenda-wrapper"></div>
            @endif
        </div>
    </div>
    <div class="daytidy-agenda-day-template daytidy-is-hidden">
        @include('partials.agenda.day', ['day_id' => ':d:', 'day' => []])
    </div>
    <div class="daytidy-agenda-row-template daytidy-is-hidden">
        @include('partials.agenda.row', ['day_id' => ':d:', 'row_id' => ':r:', 'row' => []])
    </div>
</div>
