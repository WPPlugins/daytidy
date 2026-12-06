<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-settings-wrap daytidy-settings-single-offering-wrap">
    @php
        $target = isset($config['target']) && is_array($config['target']) ? $config['target'] : [];
        $target_type = $target['type'] ?? \DayTidy\SingleOffering\Config::TARGET_NONE;
        $show_target = in_array($config['mode'] ?? '', [\DayTidy\SingleOffering\Config::MODE_CUSTOM_TARGET, \DayTidy\SingleOffering\Config::MODE_DISABLED], true);
        $show_target_page = $show_target && $target_type === \DayTidy\SingleOffering\Config::TARGET_PAGE;
        $show_target_url = $show_target && $target_type === \DayTidy\SingleOffering\Config::TARGET_URL;
    @endphp

    <form
        id="daytidy_single_offering_settings_form"
        class="daytidy-simple-form wui-stack daytidy-stack-lg daytidy-single-offering-settings-form {{ \DayTidy\Html::get_daytidy_class('simple-form') }}"
        data-success-toast="true" data-error-toast="true" data-message=".daytidy-message"
        data-action="daytidy-save-settings"
        data-daytidy-single-offering-mode-scope
        data-daytidy-single-offering-presets="{{ esc_attr(wp_json_encode($presets)) }}"
    >
        <div class="daytidy-single-offering-settings-grid">
            <div class="daytidy-single-offering-settings-panel">
                <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
                    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Offering Page', 'daytidy') }}</h3>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Configure the page used to display individual offerings.', 'daytidy') }}</p>
                </div>

                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <div class="daytidy-field-label">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-single-offering-preset">{{ esc_html__('Starter Preset', 'daytidy') }}</label>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <div class="daytidy-single-offering-preset-actions">
                            <select class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" id="daytidy-single-offering-preset" data-daytidy-single-offering-preset>
                                @foreach ($presets as $key => $preset)
                                    @php
                                        $preset_enabled = is_array($preset['enabled'] ?? null) ? array_map('sanitize_key', $preset['enabled']) : [];
                                        $preset_order = is_array($preset['order'] ?? null) ? array_map('sanitize_key', $preset['order']) : [];
                                    @endphp
                                    <option
                                        value="{!! esc_attr($key) !!}"
                                        data-daytidy-single-offering-preset-summary="{!! esc_attr($preset['description'] ?? '') !!}"
                                        data-daytidy-single-offering-preset-mode="{!! esc_attr($preset['mode'] ?? '') !!}"
                                        data-daytidy-single-offering-preset-target-type="{!! esc_attr($preset['target_type'] ?? '') !!}"
                                        data-daytidy-single-offering-preset-enabled="{!! esc_attr(implode(',', $preset_enabled)) !!}"
                                        data-daytidy-single-offering-preset-order="{!! esc_attr(implode(',', $preset_order)) !!}"
                                    >
                                        {!! esc_html($preset['label'] ?? $key) !!}
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" data-daytidy-single-offering-apply-preset>
                                {{ esc_html__('Apply Starter Preset', 'daytidy') }}
                            </button>
                        </div>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">
                            {{ esc_html__('Presets are optional starting configurations. Applying one updates the settings below so you can quickly initialize or reset this screen before saving.', 'daytidy') }}
                        </p>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}" data-daytidy-single-offering-preset-description>
                            {{ esc_html($presets[array_key_first($presets)]['description'] ?? '') }}
                        </p>
                    </div>
                </div>

                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <div class="daytidy-field-label">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-single-offering-mode">{{ esc_html__('Default Page Mode', 'daytidy') }}</label>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select"
                            id="daytidy-single-offering-mode"
                            name="daytidy[modules][offering/single_page][mode]"
                            data-daytidy-single-offering-mode
                        >
                            @foreach ($mode_options as $key => $label)
                                <option value="{!! esc_attr($key) !!}" {{ selected($config['mode'] ?? '', $key, false) }}>
                                    {!! esc_html($label) !!}
                                </option>
                            @endforeach
                        </select>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('DayTidy Page renders the generated layout. Theme Template uses your theme’s single template. Custom Page / URL redirects to your target. Disabled returns 404 unless a target is configured.', 'daytidy') }}</p>
                        @include('single-offering.theme-help', ['theme_mode' => ($config['mode'] ?? '')])
                    </div>
                </div>

                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_target ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="target" aria-hidden="{{ $show_target ? 'false' : 'true' }}">
                    <div class="daytidy-field-label">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-single-offering-target-type">{{ esc_html__('Default Redirect Target', 'daytidy') }}</label>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select"
                            id="daytidy-single-offering-target-type"
                            name="daytidy[modules][offering/single_page][target][type]"
                            data-daytidy-single-offering-target-type
                        >
                            @foreach ($target_options as $key => $label)
                                <option value="{!! esc_attr($key) !!}" {{ selected($target_type, $key, false) }}>
                                    {!! esc_html($label) !!}
                                </option>
                            @endforeach
                        </select>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Used by custom-page offerings and by disabled offerings that should redirect instead of returning 404. Choose No redirect target when missing targets should return 404/noindex.', 'daytidy') }}</p>
                    </div>
                </div>

                <div class="daytidy-field-row {{ $show_target_page ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-target-panel="page" aria-hidden="{{ $show_target_page ? 'false' : 'true' }}">
                    <div class="daytidy-field-label">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-single-offering-target-page">{{ esc_html__('Target Page', 'daytidy') }}</label>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        {!! wp_dropdown_pages([
                            'name' => 'daytidy[modules][offering/single_page][target][page_id]',
                            'id' => 'daytidy-single-offering-target-page',
                            'class' => 'wui-select daytidy-select',
                            'selected' => absint($target['page_id'] ?? 0),
                            'show_option_none' => esc_html__('Select a page', 'daytidy'),
                            'option_none_value' => 0,
                            'echo' => 0,
                        ]) !!}
                    </div>
                </div>

                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_target_url ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-target-panel="url" aria-hidden="{{ $show_target_url ? 'false' : 'true' }}">
                    <div class="daytidy-field-label">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-single-offering-target-url">{{ esc_html__('Target URL', 'daytidy') }}</label>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                            type="url"
                            id="daytidy-single-offering-target-url"
                            name="daytidy[modules][offering/single_page][target][url]"
                            value="{!! esc_attr($target['url'] ?? '') !!}"
                            placeholder="https://example.com/book-now/"
                        >
                    </div>
                </div>

                <div class="daytidy-field-row {{ $show_target ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="target" aria-hidden="{{ $show_target ? 'false' : 'true' }}">
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message_html' => wp_kses_post(esc_html__('If a custom or disabled single page does not have a valid target, direct offering and session URLs return 404 with noindex.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
                    </div>
                </div>

                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_target ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-mode-panel="target" aria-hidden="{{ $show_target ? 'false' : 'true' }}">
                    <div class="daytidy-field-label">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-single-offering-view-link">{{ esc_html__('View Link Behavior', 'daytidy') }}</label>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" id="daytidy-single-offering-view-link" name="daytidy[modules][offering/single_page][view_link_behavior]">
                            @foreach ($view_link_options as $key => $label)
                                <option value="{!! esc_attr($key) !!}" {{ selected($config['view_link_behavior'] ?? '', $key, false) }}>
                                    {!! esc_html($label) !!}
                                </option>
                            @endforeach
                        </select>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Resolved links point each view item to the generated page or configured target instead of dead disabled pages.', 'daytidy') }}</p>
                    </div>
                </div>
            </div>

            <div class="daytidy-single-offering-layout-panel">
                @php
                    ob_start();
                @endphp
                    <div class="daytidy-form-stack daytidy-single-offering-generated-layout-content">
                        {!! \Webilia\UI\Notice::render([
                            'tone' => 'info',
                            'message' => __('These settings apply to offerings that use DayTidy Page. If you choose a different default page mode, you can still use this layout by setting an individual offering’s Single Page Mode to DayTidy Page.', 'daytidy'),
                        ]) !!}

                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <div class="daytidy-field-label">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-single-offering-style">{{ esc_html__('Default Style', 'daytidy') }}</label>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" id="daytidy-single-offering-style" name="daytidy[modules][offering/single_page][style]" data-daytidy-single-offering-style>
                            @foreach ($styles as $key => $style)
                                <option value="{!! esc_attr($key) !!}" {{ selected($config['style'] ?? '', $key, false) }}>
                                    {!! esc_html($style['label'] ?? $key) !!}
                                </option>
                            @endforeach
                        </select>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('This style is used unless an offering has its own single page style selected.', 'daytidy') }}</p>
                    </div>
                </div>

                <div class="daytidy-field-row {{ ($config['style'] ?? '') === 'style2' ? '' : 'daytidy-is-hidden' }}" data-daytidy-single-offering-style2-options aria-hidden="{{ ($config['style'] ?? '') === 'style2' ? 'false' : 'true' }}">
                    <div class="daytidy-field-label">
                        <span class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Keep booking sidebar sticky', 'daytidy') }}</span>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <input type="hidden" name="daytidy[modules][offering/single_page][sticky_sidebar]" value="0">
                        <label class="daytidy-switch {{ \DayTidy\Html::get_daytidy_class('switch') }}">
                            <input type="checkbox" name="daytidy[modules][offering/single_page][sticky_sidebar]" value="1" {{ checked(!empty($config['sticky_sidebar']), true, false) }} aria-label="{!! esc_attr__('Keep booking sidebar sticky', 'daytidy') !!}">
                            <span class="daytidy-slider {{ \DayTidy\Html::get_daytidy_class('slider') }}"></span>
                        </label>
                    </div>
                </div>

                <div class="daytidy-field-row">
                    <div class="daytidy-field-label">
                        <span class="{{ \DayTidy\Html::get_daytidy_class('title--md') }} daytidy-leading-normal">{{ esc_html__('Elements', 'daytidy') }}</span>
                    </div>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <p class="description {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600">{{ esc_html__('Drag elements to change their output order. Disabled elements are not rendered on generated offering pages.', 'daytidy') }}</p>
                        <ul class="daytidy-list daytidy-single-offering-elements {{ \DayTidy\Html::get_daytidy_class('list') }}" data-daytidy-single-offering-elements>
                    @foreach (($config['elements'] ?? []) as $key => $settings)
                        @if (isset($elements[$key]))
                            @php
                                $element_label = $elements[$key]->label();
                                $element_enabled = !empty($settings['enabled']);
                                $show_title = !empty($settings['show_title']);
                                $modal_id = 'daytidy-single-offering-element-' . sanitize_html_class($key) . '-options';
                                $modal_title = sprintf(
                                    /* translators: %s: offering page element label. */
                                    esc_html__('%s Options', 'daytidy'),
                                    $element_label
                                );
                                $enable_label = sprintf(
                                    /* translators: %s: offering page element label. */
                                    esc_html__('Enable %s', 'daytidy'),
                                    $element_label
                                );
                                $disable_label = sprintf(
                                    /* translators: %s: offering page element label. */
                                    esc_html__('Disable %s', 'daytidy'),
                                    $element_label
                                );

                                ob_start();
                            @endphp
                            <div class="daytidy-form-stack daytidy-single-offering-element-options" data-daytidy-single-offering-element-options>
                                <div class="daytidy-field-row daytidy-single-offering-title-section">
                                    <div class="daytidy-field-label">
                                        <span class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Title', 'daytidy') }}</span>
                                    </div>
                                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <input
                                            type="hidden"
                                            name="daytidy[modules][offering/single_page][elements][{!! esc_attr($key) !!}][show_title]"
                                            value="0"
                                        >
                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} daytidy-single-offering-title-visibility">
                                            <input class="daytidy-checkbox {{ \DayTidy\Html::get_daytidy_class('fields') }}"
                                                type="checkbox"
                                                name="daytidy[modules][offering/single_page][elements][{!! esc_attr($key) !!}][show_title]"
                                                value="1"
                                                {{ checked($show_title, true, false) }}
                                                data-daytidy-single-offering-show-title
                                            >
                                            <span class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600">{{ esc_html__('Display title on offering pages', 'daytidy') }}</span>
                                        </label>
                                    </div>
                                </div>
                                <div
                                    class="daytidy-field-row daytidy-single-offering-custom-title-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $show_title ? '' : 'daytidy-is-hidden' }}"
                                    data-daytidy-single-offering-custom-title-row
                                    aria-hidden="{{ $show_title ? 'false' : 'true' }}"
                                >
                                    <div class="daytidy-field-label">
                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="{{ esc_attr($modal_id) }}-title">{{ esc_html__('Custom Title', 'daytidy') }}</label>
                                    </div>
                                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                                            type="text"
                                            id="{!! esc_attr($modal_id) !!}-title"
                                            name="daytidy[modules][offering/single_page][elements][{!! esc_attr($key) !!}][title]"
                                            value="{!! esc_attr($settings['title'] ?? '') !!}"
                                            placeholder="{!! esc_attr($element_label) !!}"
                                            {{ $show_title ? 'autofocus' : '' }}
                                        >
                                    </div>
                                </div>
                            </div>
                            @php
                                $modal_body = ob_get_clean();
                            @endphp
                            <li class="daytidy-list-row daytidy-single-offering-element-row {{ $element_enabled ? '' : 'daytidy-is-disabled' }} {{ \DayTidy\Html::get_daytidy_class('list-row') }}" data-daytidy-single-offering-element data-daytidy-single-offering-element-key="{{ esc_attr($key) }}">
                                <span class="daytidy-sortable-handle daytidy-single-offering-element-handle" aria-hidden="true">
                                    <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--move"></span></span>
                                </span>
                                <input
                                    type="hidden"
                                    name="daytidy[modules][offering/single_page][order][]"
                                    value="{!! esc_attr($key) !!}"
                                >
                                <input
                                    type="hidden"
                                    name="daytidy[modules][offering/single_page][elements][{!! esc_attr($key) !!}][enabled]"
                                    value="{!! esc_attr($element_enabled ? '1' : '0') !!}"
                                    data-daytidy-single-offering-element-enabled
                                >
                                <span class="daytidy-list-row-primary {{ \DayTidy\Html::get_daytidy_class(['description--sm-relaxed', 'list-row-primary']) }} daytidy-text-neutral-900">{{ esc_html($element_label) }}</span>
                                <button
                                    type="button"
                                    class="wui-button daytidy-button wui-button--tertiary daytidy-button--tertiary wui-button--icon daytidy-button--icon daytidy-single-offering-element-options-open"
                                    data-wui-modal-open="#{{ esc_attr($modal_id) }}"
                                    aria-controls="{{ esc_attr($modal_id) }}"
                                    aria-haspopup="dialog"
                                    aria-expanded="false"
                                >
                                    <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--settings" aria-hidden="true"></span></span>
                                    <span class="screen-reader-text">{{ esc_html($modal_title) }}</span>
                                </button>
                                <button
                                    type="button"
                                    class="wui-button daytidy-button wui-button--tertiary daytidy-button--tertiary wui-button--icon daytidy-button--icon daytidy-single-offering-element-toggle"
                                    data-daytidy-single-offering-element-toggle
                                    data-enable-label="{{ esc_attr($enable_label) }}"
                                    data-disable-label="{{ esc_attr($disable_label) }}"
                                    aria-label="{{ esc_attr($element_enabled ? $disable_label : $enable_label) }}"
                                    title="{{ esc_attr($element_enabled ? $disable_label : $enable_label) }}"
                                    aria-pressed="{{ $element_enabled ? 'true' : 'false' }}"
                                >
                                    <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--checkmark-circle daytidy-single-offering-element-enable-icon {{ $element_enabled ? '' : 'daytidy-is-hidden' }}" aria-hidden="true"></span></span>
                                    <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--dash-circle-fill daytidy-single-offering-element-disable-icon {{ $element_enabled ? 'daytidy-is-hidden' : '' }}" aria-hidden="true"></span></span>
                                </button>
                                {!! \Webilia\UI\Modal::render([
                                    'mount_to_body' => true,
                                    'close_label' => __('Close', 'daytidy'),
                                    'id' => $modal_id,
                                    'title' => $modal_title,
                                    'class' => 'daytidy-ui daytidy-single-offering-element-options-modal',
                                    'size' => 'small',
                                    'body_html' => $modal_body,
                                    'footer_html' => sprintf(
                                        '<button type="button" class="wui-button daytidy-button" data-wui-modal-close>%s</button>',
                                        esc_html__('Done', 'daytidy')
                                    ),
                                ]) !!}
                            </li>
                        @endif
                    @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @php
            $generated_layout_content = ob_get_clean();
        @endphp

                <div class="daytidy-single-offering-generated-layout">
                    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Generated Page Layout', 'daytidy') }}</h3>
                    {!! $generated_layout_content !!}
                </div>
            </div>
        </div>

        <div class="daytidy-row daytidy-settings-save-row daytidy-single-offering-save-row">
            <div class="daytidy-col-12 daytidy-flex daytidy-gap-3">
                {!! \DayTidy\Form::nonce('daytidy-save-settings') !!}
                {!! \DayTidy\Form::submit([
                    'label' => esc_html__('Save', 'daytidy'),
                    'id' => 'daytidy_single_offering_settings_save_button',
                    'class' => 'wui-button daytidy-button daytidy-form-submit',
                ]) !!}
                <div class="daytidy-message"></div>
            </div>
        </div>
    </form>
</div>
