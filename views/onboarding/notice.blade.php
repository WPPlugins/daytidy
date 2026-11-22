<?php defined('ABSPATH') || exit; ?>

<div class="notice notice-info daytidy-onboarding-notice {{ $native_controls ? '' : 'wui daytidy-ui' }}" data-daytidy-onboarding-entry>
    <div class="daytidy-onboarding-notice-content">
        <div>
            <p class="daytidy-onboarding-notice-title {{ $native_controls ? '' : \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }}"><strong class="daytidy-onboarding-notice-title-text">{{ esc_html__('Create your first DayTidy booking flow', 'daytidy') }}</strong></p>
            <p class="{{ $native_controls ? '' : \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Use the Offering Wizard to choose a use case, create an offering, publish a booking page, and get a short checklist for next steps.', 'daytidy') }}</p>
        </div>
        <div class="{{ $native_controls ? '' : 'wui-inline daytidy-cluster-sm' }}">
            <a class="{{ $native_controls ? 'button button-primary' : 'wui-button' }}" href="{!! esc_url($url) !!}">{{ esc_html__('Open Offering Wizard', 'daytidy') }}</a>
            <a class="{{ $native_controls ? 'button button-secondary' : 'wui-button wui-button--secondary' }}" href="{!! esc_url($dismiss_url) !!}">
                {{ esc_html__('Skip for now', 'daytidy') }}
            </a>
        </div>
    </div>
</div>
