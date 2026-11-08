<?php defined('ABSPATH') || exit; ?>

@php
    $settings_tabs = (array) ($tabs['tabs'] ?? []);
    $settings_url = $tabs['url'] ?? admin_url('admin.php?page=daytidy-settings');
    $settings_selected = (string) ($tabs['selected'] ?? 'general');
    $settings_accordions = (array) ($accordions ?? []);
    $show_general_sections = !empty($show_general_sections);
    $show_booking_sections = !empty($show_booking_sections);
    $has_open_panel = false;

    foreach ($settings_accordions as $accordion)
    {
        if (!empty($accordion['open']))
        {
            $has_open_panel = true;
            break;
        }
    }
@endphp

<ul class="daytidy-vertical-tabs daytidy-settings-vertical-tabs {{ \DayTidy\Html::get_daytidy_class('vertical-tabs') }}">
    @foreach ($settings_tabs as $tab)
        @php
            $tab_key = (string) ($tab['key'] ?? '');
            $tab_label = (string) ($tab['label'] ?? '');
            $tab_selected = $settings_selected === $tab_key;
        @endphp
        @if ($tab_key === '' || $tab_label === '')
            @continue
        @endif
        <li>
            <a
                class="daytidy-vertical-tab daytidy-settings-vertical-tab daytidy-settings-vertical-tab-root daytidy-settings-tab-{{ esc_attr(sanitize_html_class($tab_key)) }} {{ $tab_selected ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab') }}"
                href="{!! esc_url(add_query_arg('tab', $tab_key, $settings_url)) !!}"
                aria-current="{{ $tab_selected ? 'page' : 'false' }}"
                data-daytidy-vertical-tab-link="page"
            >
                @include('partials.tab-icon', ['icon' => $tab['icon'] ?? '', 'key' => $tab_key])
                <span class="daytidy-settings-tab-label">{{ esc_html($tab_label) }}</span>
            </a>
        </li>

        @if ($tab_key === 'general' && $show_general_sections)
            @foreach ($settings_accordions as $item)
                @php
                    $panel_id = 'daytidy_settings_panel_' . $loop->index;
                    $active = !empty($item['open']) || ($loop->first && !$has_open_panel);
                @endphp
                <li>
                    <a
                        class="daytidy-vertical-tab daytidy-vertical-tab-sub daytidy-settings-vertical-tab daytidy-settings-tab-section {{ $active ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class(['vertical-tab', 'vertical-tab-sub']) }}"
                        href="#{{ esc_attr($panel_id) }}"
                        aria-selected="{{ $active ? 'true' : 'false' }}"
                        tabindex="{{ $active ? '0' : '-1' }}"
                        data-daytidy-vertical-tab-link="panel"
                    >
                        @include('partials.tab-icon', ['icon' => $item['icon'] ?? '', 'key' => $item['key'] ?? ''])
                        <span class="daytidy-settings-subtab-label">{!! $item['title'] !!}</span>
                    </a>
                </li>
            @endforeach
        @endif

        @if ($tab_key === 'booking' && $tab_selected && $show_booking_sections)
            <li>
                <a
                    class="daytidy-vertical-tab daytidy-vertical-tab-sub daytidy-settings-vertical-tab daytidy-settings-tab-section daytidy-is-active {{ \DayTidy\Html::get_daytidy_class(['vertical-tab', 'vertical-tab-sub']) }}"
                    href="#daytidy_booking_settings_options"
                    aria-selected="true"
                    tabindex="0"
                    data-daytidy-vertical-tab-link="panel"
                >
                    @include('partials.tab-icon', ['icon' => 'wui-icon--auction', 'key' => 'booking_options'])
                    <span class="daytidy-settings-subtab-label">{{ esc_html__('Options', 'daytidy') }}</span>
                </a>
            </li>
            <li>
                <a
                    class="daytidy-vertical-tab daytidy-vertical-tab-sub daytidy-settings-vertical-tab daytidy-settings-tab-section {{ \DayTidy\Html::get_daytidy_class(['vertical-tab', 'vertical-tab-sub']) }}"
                    href="#daytidy_booking_settings_form"
                    aria-selected="false"
                    tabindex="-1"
                    data-daytidy-vertical-tab-link="panel"
                >
                    @include('partials.tab-icon', ['icon' => 'wui-icon--custom-field', 'key' => 'booking_form'])
                    <span class="daytidy-settings-subtab-label">{{ esc_html__('Form', 'daytidy') }}</span>
                </a>
            </li>
            @if (!apply_filters('DayTidy/F__DayTidy/Woo__enabled/enabled', false))
                <li>
                    <a
                        class="daytidy-vertical-tab daytidy-vertical-tab-sub daytidy-settings-vertical-tab daytidy-settings-tab-section {{ \DayTidy\Html::get_daytidy_class(['vertical-tab', 'vertical-tab-sub']) }}"
                        href="#daytidy_booking_settings_fees"
                        aria-selected="false"
                    tabindex="-1"
                    data-daytidy-vertical-tab-link="panel"
                >
                        @include('partials.tab-icon', ['icon' => 'wui-icon--hot-price', 'key' => 'booking_fees'])
                        <span class="daytidy-settings-subtab-label">{!! esc_html__('Fees & Tax', 'daytidy') !!}</span>
                    </a>
                </li>
            @endif
        @endif
    @endforeach
</ul>
