<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-booking-options wui-stack daytidy-stack-lg" data-offering-id="{{ $post_id }}">

    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Booking Options', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Set how customers book and confirm this offering.', 'daytidy') }}</p>
    </div>

    <div class="daytidy-row">
        <div class="daytidy-col-3">
            <label for="daytidy_booking_method" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Booking Method', 'daytidy') }}</label>
        </div>
        <div class="daytidy-col-9">{!! \DayTidy\Forms\Fields\Dropdown::html([
            'id' => 'daytidy_booking_method',
            'name' => 'daytidy[booking][method]',
            'attributes' => [
                'title' => esc_html__('Booking Method', 'daytidy'),
            ],
            'value' => $options['method'] ?? 'global',
            'options' => ['global' => esc_html__('Inherit from global options', 'daytidy')] + \DayTidy\Data\BookingMethods::get($labels ?? [])
        ]) !!}</div>
    </div>
    <div class="daytidy-row">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md') }} daytidy-no-border">{{ esc_html__('Booking Automation', 'daytidy') }}</h3>
        <div class="">
            <div class="daytidy-col-2">
                <label for="daytidy_booking_auto_confirm" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Auto Confirm Booking', 'daytidy') }}</label>
            </div>
            <div class="daytidy-col-4">{!! \DayTidy\Forms\Fields\Dropdown::html([
                'id' => 'daytidy_booking_auto_confirm',
                'name' => 'daytidy[booking][auto_confirm]',
                'attributes' => [
                    'title' => esc_html__('Auto Confirm Booking', 'daytidy'),
                ],
                'value' => $options['auto_confirm'] ?? 'global',
                'options' => [
                    'global' => esc_html__('Inherit from global options', 'daytidy'),
                    'off' => esc_html__('Disabled', 'daytidy'),
                    'paid' => esc_html__('Paid Bookings Only', 'daytidy'),
                    'free' => esc_html__('Free Bookings Only', 'daytidy'),
                    'all' => esc_html__('All Bookings', 'daytidy'),
                ]
            ]) !!}</div>
        </div>
    </div>

</div>
