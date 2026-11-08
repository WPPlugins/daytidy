<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-booking-forms wui-stack daytidy-stack-lg" data-offering-id="{{ $post_id }}">

    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Booking Forms', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Choose which details customers provide during booking.', 'daytidy') }}</p>
    </div>

    <div class="daytidy-row">
        <div class="daytidy-col-12">
            {!! \DayTidy\Forms\Fields\Switcher::html([
                'id' => 'daytidy-booking-forms-inherit',
                'name' => 'daytidy[booking][inherit_fields_from_global_options]',
                'value' => $inherit,
                'toggle' => '#daytidy-booking-forms-fields-wrapper'
            ]) !!}
            <label for="daytidy-booking-forms-inherit" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Inherit from global options', 'daytidy') }}</label>
        </div>
    </div>

    <div id="daytidy-booking-forms-fields-wrapper" class="{{ $inherit ? 'daytidy-is-hidden' : '' }} wui-stack daytidy-stack-lg">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md') }}">{{ esc_html__('Booking Fields', 'daytidy') }}</h3>
        {!! (new \DayTidy\Forms\Builder())->display([
            'name' => 'daytidy[booking][fields][booking]',
            'id' => 'daytidy-bfb',
            'fields' => $fields['booking'] ?? [],
        ]) !!}

        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md') }}">{{ esc_html__('Participant Fields', 'daytidy') }}</h3>
        {!! (new \DayTidy\Forms\Builder())->display([
            'name' => 'daytidy[booking][fields][participant]',
            'id' => 'daytidy-bfa',
            'fields' => $fields['participant'] ?? [],
        ]) !!}
    </div>

</div>
