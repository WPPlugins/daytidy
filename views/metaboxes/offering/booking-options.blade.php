<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-booking-options wui-stack daytidy-stack-lg" data-offering-id="{{ $post_id }}">

    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Booking Options', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Set how customers book and confirm this offering.', 'daytidy') }}</p>
    </div>

    <div class="daytidy-row">
        <label for="daytidy_booking_method" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Booking Method', 'daytidy') }}</label>
        {!! \DayTidy\Forms\Fields\Dropdown::html([
            'id' => 'daytidy_booking_method',
            'name' => 'daytidy[booking][method]',
            'attributes' => [
                'title' => esc_html__('Booking Method', 'daytidy'),
                'data-daytidy-booking-method-labels' => wp_json_encode($booking_method_labels),
            ],
            'value' => $options['method'] ?? 'global',
            'options' => ['global' => esc_html__('Inherit from global options', 'daytidy')] + \DayTidy\Data\BookingMethods::get($labels ?? [])
        ]) !!}
    </div>
    <div class="daytidy-row">
        <label for="daytidy_booking_progress_style" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Progress Style', 'daytidy') }}</label>
        {!! \DayTidy\Forms\Fields\Dropdown::html([
            'id' => 'daytidy_booking_progress_style',
            'name' => 'daytidy[booking][progress_style]',
            'value' => \DayTidy\Data\BookingProgressStyles::normalize($options['progress_style'] ?? null) ?? 'global',
            'options' => ['global' => esc_html__('Inherit from global options', 'daytidy')] + \DayTidy\Data\BookingProgressStyles::get(),
        ]) !!}
    </div>
    @if (($data['daytidy_offering_type'] ?? '') === \DayTidy\Data\OfferingTypes::APPOINTMENT)
        <div class="daytidy-field-row">
            <input type="hidden" name="daytidy[booking][independent_appointments]" value="0">
            <label class="wui-choice">
                <input type="checkbox" name="daytidy[booking][independent_appointments]" value="1" {{ !empty($options['independent_appointments']) ? 'checked' : '' }}>
                {{ __('Schedule each appointment separately', 'daytidy') }}
            </label>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('For Services → Sessions bookings, give each service quantity its own appointment. Customers can choose separate times, the same time with different staff, or an ordered sequence with one staff member.', 'daytidy') }}</p>
        </div>
    @endif
    <div class="daytidy-row">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md') }} daytidy-no-border">{{ esc_html__('Booking Automation', 'daytidy') }}</h3>
        <div class="daytidy-stack daytidy-stack-sm">
            <label for="daytidy_booking_auto_confirm" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Auto Confirm Booking', 'daytidy') }}</label>
            {!! \DayTidy\Forms\Fields\Dropdown::html([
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
            ]) !!}
        </div>
    </div>

</div>
