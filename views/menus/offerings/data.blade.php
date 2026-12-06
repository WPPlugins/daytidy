<?php defined('ABSPATH') || exit; ?>

<hr class="wp-header-end">
<div class="wrap wui daytidy-ui daytidy-wrap">
    <div class="{{ \DayTidy\Html::get_daytidy_class('main') }}">
        <form class="daytidy-simple-form daytidy-form-stack wui-card" data-action="daytidy-save-offering-data" data-message=".daytidy-offering-data-message">
            <div class="wui-stack">
                <h2 class="wui-section__title {{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Custom Fields', 'daytidy') }}</h2>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Create global custom fields for Offering Data. These fields are shown in every offering editor.', 'daytidy') }}</p>
            </div>
            <input type="hidden" name="daytidy[fields]" value="">
            {!! $form !!}
            <div class="daytidy-offering-data-message" aria-live="polite"></div>
            <div class="wui-inline">
                {!! \DayTidy\Form::nonce('daytidy-save-offering-data') !!}
                {!! \DayTidy\Form::submit(['label' => esc_html__('Save', 'daytidy'), 'class' => 'wui-button daytidy-form-submit']) !!}
            </div>
        </form>
    </div>
</div>
