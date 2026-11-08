<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-settings-wrap daytidy-settings-general-wrap">
    <h3 class="screen-reader-text {{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('General Options', 'daytidy') }}</h3>
    @php
        $has_open_panel = false;

        foreach ($accordions as $accordion)
        {
            if (!empty($accordion['open']))
            {
                $has_open_panel = true;
                break;
            }
        }
    @endphp
    <form id="daytidy_settings_form" class="daytidy-simple-form daytidy-form-stack {{ \DayTidy\Html::get_daytidy_class('simple-form') }}" data-success-toast="true" data-error-toast="true" data-message=".daytidy-message" data-action="daytidy-save-settings">

        @php
            do_action('DayTidy/A__views/menus/settings/tabs/general__form_top', $settings);
        @endphp

        <div class="daytidy-settings-tabs daytidy-metabox-stuck">
            @include('menus.settings.partials.vertical-tabs', [
                'tabs' => $tabs,
                'accordions' => $accordions,
                'show_general_sections' => true,
            ])

            <div class="daytidy-vertical-tab-contents-wrapper daytidy-settings-tab-contents-wrapper {{ \DayTidy\Html::get_daytidy_class(['surface', 'vertical-tab-contents-wrapper']) }}">
                @foreach ($accordions as $item)
                    @php
                        $panel_id = 'daytidy_settings_panel_' . $loop->index;
                        $active = !empty($item['open']) || ($loop->first && !$has_open_panel);
                    @endphp
                    <div class="daytidy-vertical-tab-contents daytidy-settings-tab-content {{ $active ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents') }}" id="{{ esc_attr($panel_id) }}" aria-hidden="{{ $active ? 'false' : 'true' }}">
                        <div class="daytidy-settings-panel">
                            <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
                                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! $item['panel_title'] ?? $item['title'] !!}</h4>
                                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html($item['description'] ?? __('Configure these DayTidy settings.', 'daytidy')) }}</p>
                            </div>
                            <div class="daytidy-form-stack">{!! $item['content'] !!}</div>
                        </div>
                    </div>
                @endforeach

                <div class="daytidy-settings-save-row">
                    {!! \DayTidy\Form::nonce('daytidy-save-settings') !!}
                    {!! \DayTidy\Form::submit([
                        'label' => esc_html__('Save', 'daytidy'),
                        'id' => 'daytidy_settings_save_button',
                        'class' => 'wui-button daytidy-button daytidy-form-submit',
                    ]) !!}
                    <div class="daytidy-message"></div>
                </div>
            </div>
        </div>

        @php
            do_action('DayTidy/A__views/menus/settings/tabs/general__form_bottom', $settings);
        @endphp

    </form>
</div>
