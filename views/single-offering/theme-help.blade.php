<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-form-stack daytidy-pt-2 {{ $theme_mode === 'theme' ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="theme" aria-hidden="{{ $theme_mode === 'theme' ? 'false' : 'true' }}">
    <p class="daytidy-body-md">
        {{ esc_html__('The active theme displays this offering. Without a dedicated Offering template, WordPress uses the theme’s normal single-page fallback.', 'daytidy') }}
    </p>
    @if (\DayTidy\Widgets\Blocks::supported() && function_exists('wp_is_block_theme') && wp_is_block_theme() && current_user_can('edit_theme_options'))
        <div class="daytidy-cluster">
            <a class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" href="{{ esc_url(admin_url('site-editor.php?path=%2Fwp_template')) }}">
                {{ esc_html__('Open Site Editor Templates', 'daytidy') }}
            </a>
        </div>
    @else
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('To design an Offering template in the Site Editor, use a block theme and WordPress 6.3 or later.', 'daytidy') }}</p>
    @endif
</div>
