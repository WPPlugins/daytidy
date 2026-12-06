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
    @php
        $payment_mode = $options['payment_policy']['mode'] ?? 'full';
        $show_deposit = in_array($payment_mode, ['fixed', 'percentage'], true);
    @endphp
    <section class="daytidy-row" data-daytidy-payment-settings aria-labelledby="daytidy-booking-payments-heading">
        <h3 id="daytidy-booking-payments-heading" class="{{ \DayTidy\Html::get_daytidy_class('title--md') }} daytidy-no-border">{{ esc_html__('Booking Payments', 'daytidy') }}</h3>
        <div class="daytidy-row">
            <div class="daytidy-stack daytidy-stack-sm {{ $show_deposit ? 'daytidy-col-6' : 'daytidy-col-12' }}" data-daytidy-payment-policy-column>
                <label for="daytidy_payment_policy" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Online Payment Policy', 'daytidy') }}</label>
                {!! \DayTidy\Forms\Fields\Dropdown::html([
                    'id' => 'daytidy_payment_policy',
                    'name' => 'daytidy[booking][payment_policy][mode]',
                    'attributes' => ['data-daytidy-payment-policy' => '1', 'aria-controls' => 'daytidy-booking-deposit-field'],
                    'value' => $payment_mode,
                    'options' => \DayTidy\Booking\DepositPolicy::modes(),
                ]) !!}
            </div>
            <div id="daytidy-booking-deposit-field" class="daytidy-col-6 daytidy-stack daytidy-stack-sm {{ $show_deposit ? '' : 'daytidy-is-hidden' }}" data-daytidy-payment-deposit @if (!$show_deposit) hidden @endif>
                <label for="daytidy_deposit_value" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Deposit Amount or Percentage', 'daytidy') }}</label>
                {!! \DayTidy\Forms\Fields\Number::html([
                    'id' => 'daytidy_deposit_value',
                    'name' => 'daytidy[booking][payment_policy][value]',
                    'value' => $options['payment_policy']['value'] ?? '',
                    'attributes' => [
                        'min' => 0,
                        'step' => 0.01,
                        'aria-describedby' => 'daytidy_deposit_value_help',
                    ] + ($show_deposit ? [] : ['disabled' => 'disabled']),
                ]) !!}
                <p id="daytidy_deposit_value_help" class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Enter an amount in the offering currency or a percentage such as 25.', 'daytidy') }}</p>
            </div>
        </div>
    </section>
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
