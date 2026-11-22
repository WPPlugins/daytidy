<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-settings-wrap daytidy-settings-customization-wrap">
    <form id="daytidy_settings_form" class="daytidy-simple-form daytidy-form-stack {{ \DayTidy\Html::get_daytidy_class('simple-form') }}" data-success-toast="true" data-error-toast="true" data-message=".daytidy-message" data-action="daytidy-save-customization">
        <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Customization', 'daytidy') }}</h3>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Customize the colors used by DayTidy on the frontend.', 'daytidy') }}</p>
        </div>

        <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <div class="daytidy-field-label">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-primary-color">{{ esc_html__('Primary Color', 'daytidy') }}</label>
            </div>
            <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                {!! \DayTidy\Form::colorpicker([
                    'name' => 'daytidy[primary_color]',
                    'id' => 'daytidy-primary-color',
                    'class' => 'daytidy-colorpicker wui-input daytidy-input',
                    'value' => $settings->primaryColorOverride(),
                    'default' => \DayTidy\Data\GeneralSettings::DEFAULT_PRIMARY_COLOR,
                ]) !!}
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Choose any frontend color. Text and icons adjust automatically for contrast. Use Default to restore the original green.', 'daytidy') }}</p>
            </div>
        </div>

        <div class="daytidy-settings-save-row">
            {!! \DayTidy\Form::nonce('daytidy-save-customization') !!}
            {!! \DayTidy\Form::submit([
                'label' => esc_html__('Save', 'daytidy'),
                'id' => 'daytidy_settings_save_button',
                'class' => 'wui-button daytidy-button daytidy-form-submit',
            ]) !!}
            <div class="daytidy-message"></div>
        </div>
    </form>
</div>
