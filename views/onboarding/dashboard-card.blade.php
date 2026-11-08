<?php defined('ABSPATH') || exit; ?>

<section class="wui-card wui-stack daytidy-onboarding-dashboard-card" data-daytidy-onboarding-entry>
    <div class="wui-stack daytidy-stack-sm">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('First booking setup', 'daytidy') }}</h2>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Create a ready-to-edit booking flow from any DayTidy preset with a published booking page.', 'daytidy') }}</p>
        <div class="wui-inline daytidy-cluster-sm">
            <a class="wui-button" href="{{ esc_url($url) }}">{{ esc_html__('Open setup wizard', 'daytidy') }}</a>
            @if (!empty($show_dismiss))
                <button type="button" class="wui-button wui-button--secondary" data-daytidy-onboarding-dismiss data-nonce="{{ esc_attr($nonce) }}">
                    {{ esc_html__('Dismiss reminder', 'daytidy') }}
                </button>
            @endif
        </div>
    </div>
</section>
