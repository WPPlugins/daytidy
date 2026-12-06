<?php defined('ABSPATH') || exit; ?>

@php
    $show_generated = in_array($mode, [\DayTidy\SingleOffering\Config::MODE_GENERATED, \DayTidy\SingleOffering\Config::MODE_INHERIT], true);
    $show_target = in_array($mode, [\DayTidy\SingleOffering\Config::MODE_CUSTOM_TARGET, \DayTidy\SingleOffering\Config::MODE_DISABLED], true);
    $show_target_page = $show_target && ($target['type'] ?? '') === \DayTidy\SingleOffering\Config::TARGET_PAGE;
    $show_target_url = $show_target && ($target['type'] ?? '') === \DayTidy\SingleOffering\Config::TARGET_URL;
    $show_sticky_sidebar = $show_generated && ($style === 'style2' || ($style === '' && $global_style === 'style2'));
@endphp

<div class="wui daytidy-ui daytidy-form-stack daytidy-single-offering-metabox-settings" data-daytidy-single-offering-mode-scope data-daytidy-single-offering-target-scope>
    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Single Page', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Choose how visitors open and view this offering page.', 'daytidy') }}</p>
    </div>
    <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label">
            <label for="daytidy-single-page-mode" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Single Page Mode', 'daytidy') }}</label>
        </div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" id="daytidy-single-page-mode" name="daytidy[single_page_mode]" data-daytidy-single-offering-mode>
                @foreach ($mode_options as $key => $label)
                    <option value="{!! esc_attr($key) !!}" {{ selected($mode, $key, false) }}>{!! esc_html($label) !!}</option>
                @endforeach
            </select>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Choose whether this offering uses the DayTidy-generated page, a custom page, or no public single page.', 'daytidy') }}</p>
            @include('single-offering.theme-help', ['theme_mode' => $mode])
        </div>
    </div>

    <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_generated ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="generated" aria-hidden="{{ $show_generated ? 'false' : 'true' }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label">
            <label for="daytidy-single-page-style" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Single Page Style', 'daytidy') }}</label>
        </div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" id="daytidy-single-page-style" name="daytidy[single_page_style]" data-daytidy-single-offering-style data-default-style="{{ esc_attr($global_style) }}">
                @foreach ($style_options as $key => $label)
                    <option value="{!! esc_attr($key) !!}" {{ selected($style, $key, false) }}>{!! esc_html($label) !!}</option>
                @endforeach
            </select>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Generated DayTidy pages use this style. Custom and disabled pages ignore it.', 'daytidy') }}</p>
        </div>
    </div>

    <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_sticky_sidebar ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-style2-options aria-hidden="{{ $show_sticky_sidebar ? 'false' : 'true' }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label">
            <label for="daytidy-single-page-sticky-sidebar" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Booking Sidebar', 'daytidy') }}</label>
        </div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" id="daytidy-single-page-sticky-sidebar" name="daytidy[single_page_sticky_sidebar]">
                <option value="" {{ selected($sticky_sidebar, '', false) }}>{!! esc_html__('Inherit Global', 'daytidy') !!}</option>
                <option value="1" {{ selected($sticky_sidebar, '1', false) }}>{!! esc_html__('Sticky', 'daytidy') !!}</option>
                <option value="0" {{ selected($sticky_sidebar, '0', false) }}>{!! esc_html__('Not Sticky', 'daytidy') !!}</option>
            </select>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Controls the booking sidebar when this offering uses Style 2.', 'daytidy') }}</p>
        </div>
    </div>

    <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_target ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="target" aria-hidden="{{ $show_target ? 'false' : 'true' }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label">
            <label for="daytidy-single-page-target-type" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Redirect Target', 'daytidy') }}</label>
        </div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select"
                id="daytidy-single-page-target-type"
                name="daytidy[single_page_target][type]"
                data-daytidy-single-offering-target-type
            >
                @foreach ($target_options as $key => $label)
                    <option value="{!! esc_attr($key) !!}" {{ selected($target['type'] ?? '', $key, false) }}>{!! esc_html($label) !!}</option>
                @endforeach
            </select>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Used when this offering points to a custom page, or when disabled pages should redirect instead of returning 404. Choose No redirect target when missing targets should return 404/noindex.', 'daytidy') }}</p>
        </div>
    </div>

    <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_target_page ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-target-panel="page" aria-hidden="{{ $show_target_page ? 'false' : 'true' }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label">
            <label for="daytidy-single-page-target-page" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Target Page', 'daytidy') }}</label>
        </div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            {!! wp_dropdown_pages([
                'name' => 'daytidy[single_page_target][page_id]',
                'id' => 'daytidy-single-page-target-page',
                'class' => \DayTidy\Html::get_daytidy_class('fields') . ' wui-select daytidy-select',
                'selected' => absint($target['page_id'] ?? 0),
                'show_option_none' => esc_html__('Select a page', 'daytidy'),
                'option_none_value' => 0,
                'echo' => 0,
            ]) !!}
        </div>
    </div>

    <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_target_url ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-target-panel="url" aria-hidden="{{ $show_target_url ? 'false' : 'true' }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label">
            <label for="daytidy-single-page-target-url" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Target URL', 'daytidy') }}</label>
        </div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                type="url"
                id="daytidy-single-page-target-url"
                name="daytidy[single_page_target][url]"
                value="{!! esc_attr($target['url'] ?? '') !!}"
                placeholder="https://example.com/book-now/"
            >
        </div>
    </div>

    <div class="daytidy-row daytidy-field-row daytidy-field-row-offset {{ $show_target ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="target" aria-hidden="{{ $show_target ? 'false' : 'true' }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label" aria-hidden="true"></div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message_html' => wp_kses_post(esc_html__('If this offering uses a custom or disabled single page without a valid target, direct offering and session URLs return 404 with noindex.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
        </div>
    </div>

    <div class="daytidy-row daytidy-field-row {{ $show_target ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="target" aria-hidden="{{ $show_target ? 'false' : 'true' }}">
        <div class="daytidy-col-3 daytidy-col-label daytidy-field-label">
            <span class="daytidy-offering-shortcode-label">{{ esc_html__('Booking Shortcode', 'daytidy') }}</span>
        </div>
        <div class="daytidy-col-9 daytidy-col-field daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            {!! \DayTidy\Form::copyableCode([
                'value' => '[daytidy-booking id="' . absint($post_id) . '"]',
                'class' => 'daytidy-single-offering-booking-shortcode',
            ]) !!}
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Use this on a custom page when this offering should not use a generated DayTidy single page.', 'daytidy') }}</p>
        </div>
    </div>
</div>
