<?php defined('ABSPATH') || exit; ?>

<section class="daytidy-manual-booking-section daytidy-manual-booking-section--options">
    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Options', 'daytidy') }}</h3>

    <div class="wui daytidy-ui daytidy-manual-booking-options">
        @foreach ($options as $option)
            @php($quantity = absint($selected_options[$option->id()] ?? 0))
            @php($option->setSessions($draft->sessionsForOption($option->id())))
            <div class="daytidy-list-row {{ \DayTidy\Html::get_daytidy_class(['fields-gap', 'list-row'], 'admin') }}">
                <div class="daytidy-list-row-primary {{ \DayTidy\Html::get_daytidy_class('list-row-primary', 'admin') }}">
                    <strong class="daytidy-manual-booking-option-title">{{ $option->title() }}</strong>
                    <span class="daytidy-manual-booking-option-price">{{ $price->setAmount($option->price())->render() }}</span>
                    @if (!$draft->usesAppointments() && $option->isUnavailable($quantity ?: 1))
                        <span class="wui-badge wui-badge--warning">{{ esc_html__('Conflict', 'daytidy') }}</span>
                    @endif
                </div>
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-manual-option-{{ esc_attr($option->id()) }}">{{ esc_html($option->title()) }}</label>
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input"
                    type="number"
                    id="daytidy-manual-option-{!! esc_attr($option->id()) !!}"
                    name="daytidy_manual[options][{!! esc_attr($option->id()) !!}]"
                    min="0"
                    step="1"
                    value="{!! esc_attr($quantity) !!}"
                >
            </div>
        @endforeach
    </div>
</section>
