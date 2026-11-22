<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-settings-wrap daytidy-settings-booking-wrap">
    <form id="daytidy_settings_form" class="daytidy-simple-form wui-stack daytidy-stack-lg {{ \DayTidy\Html::get_daytidy_class('simple-form') }}" data-success-toast="true" data-error-toast="true" data-message=".daytidy-message" data-action="daytidy-save-booking-form">
        <div class="daytidy-settings-booking-panels">
            <div
                class="daytidy-vertical-tab-contents daytidy-settings-tab-content daytidy-settings-booking-tab-content daytidy-is-active {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents') }}"
                id="daytidy_booking_settings_options"
                aria-hidden="false"
            >
                <div class="daytidy-settings-booking-panel daytidy-settings-booking-options-panel">
                    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
                        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Booking Options', 'daytidy') }}</h3>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Set the default booking behavior for all offerings.', 'daytidy') }}</p>
                    </div>
                    {!! (new DayTidy\Modules\Booking\Core\Module())->bookingOptionsForm(new \DayTidy\Forms\Generators\Cols26()) !!}
                </div>
            </div>
            <div
                class="daytidy-vertical-tab-contents daytidy-settings-tab-content daytidy-settings-booking-tab-content {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents') }}"
                id="daytidy_booking_settings_form"
                aria-hidden="true"
            >
                <div class="daytidy-settings-booking-panel daytidy-settings-booking-form-panel wui-stack daytidy-stack-lg">
                    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
                        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Booking Form', 'daytidy') }}</h3>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Choose the information collected from customers and participants.', 'daytidy') }}</p>
                    </div>
                    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Booking Fields', 'daytidy') }}</h3>
                    {!! (new \DayTidy\Forms\Builder())->display([
                        'name' => 'daytidy[booking][fields][booking]',
                        'id' => 'daytidy-bfb',
                        'fields' => $config['fields']['booking'] ?? [],
                    ]) !!}

                    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Participant Fields', 'daytidy') }}</h3>
                    {!! (new \DayTidy\Forms\Builder())->display([
                        'name' => 'daytidy[booking][fields][participant]',
                        'id' => 'daytidy-bfa',
                        'fields' => $config['fields']['participant'] ?? [],
                    ]) !!}
                </div>
            </div>
            @if (!apply_filters('DayTidy/F__DayTidy/Woo__enabled/enabled', false))
                <div
                    class="daytidy-vertical-tab-contents daytidy-settings-tab-content daytidy-settings-booking-tab-content {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents') }}"
                    id="daytidy_booking_settings_fees"
                    aria-hidden="true"
                >
                    <div class="daytidy-settings-booking-panel daytidy-settings-booking-fees-panel wui-stack daytidy-stack-lg">
                        <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
                            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! esc_html__('Fees & Tax', 'daytidy') !!}</h3>
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Configure the fees and taxes applied to bookings.', 'daytidy') }}</p>
                        </div>
                        {!! (new \DayTidy\Fees\Builder())->display([
                            'name' => 'daytidy[booking][fees]',
                            'id' => 'daytidy-fees',
                            'fees' => $config['fees'] ?? [],
                            'title_class' => \DayTidy\Html::get_daytidy_class('title--lg'),
                        ]) !!}
                        <hr class="daytidy-settings-section-divider">
                        {!! (new \DayTidy\Taxes\Builder())->display([
                            'name' => 'daytidy[booking][taxes]',
                            'id' => 'daytidy-taxes',
                            'taxes' => $config['taxes'] ?? [],
                            'title_class' => \DayTidy\Html::get_daytidy_class('title--lg'),
                        ]) !!}
                    </div>
                </div>
            @endif
        </div>
        <div class="daytidy-settings-save-row">
            {!! \DayTidy\Form::nonce('daytidy-save-booking-form') !!}
            {!! \DayTidy\Form::submit([
                'label' => esc_html__('Save', 'daytidy'),
                'id' => 'daytidy_settings_save_button',
                'class' => 'wui-button daytidy-button daytidy-form-submit',
            ]) !!}
            <div class="daytidy-message"></div>
        </div>
    </form>
</div>
