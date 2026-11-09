<?php defined('ABSPATH') || exit; ?>

@php
    $name = 'daytidy[view]';
    $active_type = $config['type'] ?? 'list';
    $active_style = $config['style'] ?? 'default';
    $filters = $config['filters'] ?? [];
    $display = $config['display'] ?? [];
    $pagination = $config['pagination'] ?? [];
    $link = $config['link'] ?? [];
    $date_format = $config['date_format'] ?? [];
    $date_range = $config['date_range'] ?? [];
    $sessions = $config['sessions'] ?? [];
    $common_display_keys = array_keys($display['common'] ?? []);
    $display_left_column = array_values(array_intersect(['show_image', 'show_taxonomies', 'show_offering_data'], $common_display_keys));
    $display_right_column = array_values(array_intersect(['show_title', 'show_datetime', 'show_excerpt', 'show_action'], $common_display_keys));
    $display_columns = [$display_left_column, array_merge($display_right_column, array_diff($common_display_keys, array_merge($display_left_column, $display_right_column)))];
@endphp

<div class="wui daytidy-ui daytidy-view-builder daytidy-metabox daytidy-metabox-stuck" data-daytidy-view-builder>
    @php
        wp_nonce_field(\DayTidy\Posts\View::PT, \DayTidy\Posts\View::NONCE);
    @endphp

    <ul class="daytidy-vertical-tabs daytidy-view-builder-tabs {{ \DayTidy\Html::get_daytidy_class('vertical-tabs', 'admin') }}">
        <li>
            <a class="daytidy-vertical-tab daytidy-view-builder-tab daytidy-view-builder-tab-view daytidy-is-active {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}" href="#daytidy_view_builder_view" aria-selected="true" tabindex="0"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--eye" aria-hidden="true"></span></span>{{ esc_html__('View', 'daytidy') }}</a>
        </li>
        <li>
            <a class="daytidy-vertical-tab daytidy-view-builder-tab daytidy-view-builder-tab-time {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}" href="#daytidy_view_builder_date_time" aria-selected="false" tabindex="-1"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--clipboard-clock" aria-hidden="true"></span></span>{!! esc_html__('Date & Time', 'daytidy') !!}</a>
        </li>
        <li>
            <a class="daytidy-vertical-tab daytidy-view-builder-tab daytidy-view-builder-tab-style {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}" href="#daytidy_view_builder_style" aria-selected="false" tabindex="-1"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--customizer" aria-hidden="true"></span></span>{{ esc_html__('Style', 'daytidy') }}</a>
        </li>
        <li>
            <a class="daytidy-vertical-tab daytidy-view-builder-tab daytidy-view-builder-tab-filter {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}" href="#daytidy_view_builder_filter" aria-selected="false" tabindex="-1"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--search-area" aria-hidden="true"></span></span>{{ esc_html__('Filter', 'daytidy') }}</a>
        </li>
    </ul>

    <div class="daytidy-vertical-tab-contents-wrapper {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents-wrapper', 'admin') }}">
        <div class="daytidy-vertical-tab-contents daytidy-is-active {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}" id="daytidy_view_builder_view" aria-hidden="false">
            <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('View', 'daytidy') }}</h3>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Choose how offerings appear in this view.', 'daytidy') }}</p>
            </div>
            <div class="daytidy-field-row daytidy-view-type-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-type">{{ esc_html__('View Type', 'daytidy') }}</label>
                <div class="daytidy-field-control">
                    <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-type" name="{{ $name }}[type]" data-daytidy-view-type tabindex="-1">
                        @foreach ($types as $type => $label)
                            <option value="{!! esc_attr($type) !!}" {{ $active_type === $type ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="daytidy-view-type-cards" aria-label="{{ esc_attr__('View Type', 'daytidy') }}">
                @foreach ($types as $type => $label)
                    @php
                        $preview_type = 'full_calendar' === $type ? 'calendar' : $type;
                    @endphp
                    <button
                        type="button"
                        class="daytidy-view-type-card {{ $active_type === $type ? 'daytidy-is-selected' : '' }}"
                        data-daytidy-view-type-card="{{ esc_attr($type) }}"
                        aria-pressed="{{ $active_type === $type ? 'true' : 'false' }}"
                    >
                        <img class="daytidy-view-type-preview" src="{{ esc_url(\DayTidy\Assets::url('img/view-type-' . $preview_type . '.svg')) }}" width="195" height="145" alt="" aria-hidden="true">
                        <svg class="daytidy-view-type-outline" width="195" height="145" viewBox="0 0 195 145" aria-hidden="true" focusable="false">
                            <path d="M179.236 0.426758H15.4307C7.14424 0.426758 0.426758 7.14424 0.426758 15.4307V128.835C0.426758 137.122 7.14424 143.839 15.4307 143.839H179.236C187.522 143.839 194.239 137.122 194.239 128.835V15.4307C194.239 7.14424 187.522 0.426758 179.236 0.426758Z" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="screen-reader-text">{{ esc_html('full_calendar' === $type ? __('Calendar', 'daytidy') : $label) }}</span>
                    </button>
                @endforeach
            </div>

            <div class="daytidy-view-type-description daytidy-view-type-panel<?php echo e('list' !== $active_type ? ' daytidy-is-hidden' : ''); ?>" data-daytidy-view-panel="list" <?php echo e('list' !== $active_type ? 'hidden' : ''); ?>>
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug"><?php echo e(esc_html__('List', 'daytidy')); ?></h4>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} daytidy-text-neutral-900"><?php echo e(esc_html__('Shows offering sessions in a stacked list that is easy to scan. Use this when offering details and excerpts matter more than compact density.', 'daytidy')); ?></p>
            </div>

            <div class="daytidy-view-type-description daytidy-view-type-panel<?php echo e('grid' !== $active_type ? ' daytidy-is-hidden' : ''); ?>" data-daytidy-view-panel="grid" <?php echo e('grid' !== $active_type ? 'hidden' : ''); ?>>
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug"><?php echo e(esc_html__('Grid', 'daytidy')); ?></h4>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} daytidy-text-neutral-900"><?php echo e(esc_html__('Shows offering sessions in responsive cards. Use this when images and visual browsing are important.', 'daytidy')); ?></p>
            </div>

            <div class="daytidy-view-type-description daytidy-view-type-panel<?php echo e('full_calendar' !== $active_type ? ' daytidy-is-hidden' : ''); ?>" data-daytidy-view-panel="full_calendar" <?php echo e('full_calendar' !== $active_type ? 'hidden' : ''); ?>>
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug"><?php echo e(esc_html__('Calendar', 'daytidy')); ?></h4>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} daytidy-text-neutral-900"><?php echo e(esc_html__('Shows offering sessions in a calendar with month, week, and day views. Use this when visitors need to understand offerings by date.', 'daytidy')); ?></p>
            </div>
        </div>

        <div class="daytidy-vertical-tab-contents daytidy-view-date-time {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}" id="daytidy_view_builder_date_time" aria-hidden="true">
            <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('Date and Time', 'daytidy') }}</h3>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Set which dates and times appear and how they are formatted.', 'daytidy') }}</p>
            </div>

            <div class="daytidy-view-builder-section wui-stack daytidy-stack-md">
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--xs', 'admin') }} daytidy-text-neutral-900">{{ esc_html__('Limit which offering sessions this view can show. Presets and relative offsets use the site timezone.', 'daytidy') }}</p>

                @foreach ([
                    'start' => [
                        'label' => esc_html__('Start Date', 'daytidy'),
                        'description' => esc_html__('Sessions must end after this boundary. Start dates use the beginning of the selected day.', 'daytidy'),
                    ],
                    'end' => [
                        'label' => esc_html__('End Date', 'daytidy'),
                        'description' => esc_html__('Sessions must start before this boundary. End dates include the full selected day.', 'daytidy'),
                    ],
                ] as $range_side => $range_meta)
                    @php
                        $range_value = isset($date_range[$range_side]) && is_array($date_range[$range_side]) ? $date_range[$range_side] : [];
                        $range_mode = $range_value['mode'] ?? 'none';
                        $fixed_hidden = 'fixed' !== $range_mode;
                        $relative_hidden = 'relative' !== $range_mode;
                    @endphp
                    <div class="daytidy-view-date-range daytidy-form-stack {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}" data-daytidy-date-range>
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-date-range-{{ $range_side }}-mode">{{ $range_meta['label'] }}</label>

                        <div class="daytidy-field-row">
                            <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-date-range-{{ $range_side }}-mode" name="{{ $name }}[date_range][{{ $range_side }}][mode]" data-daytidy-date-range-mode>
                                    @foreach ($date_range_modes as $mode => $label)
                                        <option value="{!! esc_attr($mode) !!}" {{ $range_mode === $mode ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                                    @endforeach
                                </select>
                                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ $range_meta['description'] }}</p>
                            </div>
                        </div>

                        <div class="daytidy-form-stack">
                            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}{{ $fixed_hidden ? ' daytidy-is-hidden' : '' }}" data-daytidy-date-range-fixed {{ $fixed_hidden ? 'hidden' : '' }}>
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-view-date-range-{{ $range_side }}-date">{{ esc_html__('Specific Date', 'daytidy') }}</label>
                                <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="date" id="daytidy-view-date-range-{{ $range_side }}-date" name="{{ $name }}[date_range][{{ $range_side }}][date]" value="{!! esc_attr($range_value['date'] ?? '') !!}">
                            </div>
                            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}{{ $relative_hidden ? ' daytidy-is-hidden' : '' }}" data-daytidy-date-range-relative {{ $relative_hidden ? 'hidden' : '' }}>
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-view-date-range-{{ $range_side }}-amount">{{ esc_html__('Relative Amount', 'daytidy') }}</label>
                                <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number" min="0" max="10000" id="daytidy-view-date-range-{{ $range_side }}-amount" name="{{ $name }}[date_range][{{ $range_side }}][amount]" value="{!! esc_attr($range_value['amount'] ?? 0) !!}">
                            </div>
                            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}{{ $relative_hidden ? ' daytidy-is-hidden' : '' }}" data-daytidy-date-range-relative {{ $relative_hidden ? 'hidden' : '' }}>
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-view-date-range-{{ $range_side }}-direction">{{ esc_html__('Relative Direction', 'daytidy') }}</label>
                                <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-date-range-{{ $range_side }}-direction" name="{{ $name }}[date_range][{{ $range_side }}][direction]">
                                    @foreach ($date_range_directions as $direction => $label)
                                        <option value="{!! esc_attr($direction) !!}" {{ ($range_value['direction'] ?? 'future') === $direction ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}{{ $relative_hidden ? ' daytidy-is-hidden' : '' }}" data-daytidy-date-range-relative {{ $relative_hidden ? 'hidden' : '' }}>
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-view-date-range-{{ $range_side }}-unit">{{ esc_html__('Relative Unit', 'daytidy') }}</label>
                                <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-date-range-{{ $range_side }}-unit" name="{{ $name }}[date_range][{{ $range_side }}][unit]">
                                    @foreach ($date_range_units as $unit => $label)
                                        <option value="{!! esc_attr($unit) !!}" {{ ($range_value['unit'] ?? 'days') === $unit ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="daytidy-view-builder-section daytidy-view-date-time-choice-section wui-stack daytidy-stack-md">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--xs', 'admin') }}">{{ esc_html__('Offering Timing', 'daytidy') }}</h4>
                <div class="daytidy-cluster daytidy-cluster-md">
                    @foreach ($statuses as $status => $label)
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-check-row">
                            <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="{{ $name }}[statuses][]" value="{!! esc_attr($status) !!}" {{ in_array($status, $config['statuses'] ?? [], true) ? 'checked' : '' }}>
                            <span class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} daytidy-text-neutral-900">{{ esc_html($label) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="daytidy-view-builder-section daytidy-view-date-time-choice-section wui-stack daytidy-stack-md {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-session-mode">{{ esc_html__('Sessions', 'daytidy') }}</label>
                <div class="daytidy-field-row">
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-session-mode" name="{{ $name }}[sessions][mode]" title="{{ esc_html__('Session Mode', 'daytidy') }}" data-daytidy-view-session-mode>
                            @foreach ($session_modes as $mode => $label)
                                <option value="{!! esc_attr($mode) !!}" {{ ($sessions['mode'] ?? 'all') === $mode ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                            @endforeach
                        </select>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} {{ ($sessions['mode'] ?? 'all') !== 'one' ? ' daytidy-is-hidden' : '' }}" data-daytidy-view-session-help {{ ($sessions['mode'] ?? 'all') !== 'one' ? 'hidden' : '' }}>{{ esc_html__('One session per offering uses the selected date range, timing, and filters first, then shows the first matching session for each offering.', 'daytidy') }}</p>
                    </div>
                </div>
            </div>

            <div class="daytidy-view-builder-section wui-stack daytidy-stack-md">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--xs', 'admin') }}">{{ esc_html__('Date Formats', 'daytidy') }}</h4>
                <div class="daytidy-field-row">
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-view-date-format-mode">{{ esc_html__('Date format mode', 'daytidy') }}</label>
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-date-format-mode" name="{{ $name }}[date_format][mode]" data-daytidy-date-format-mode title="{{ esc_html__('Mode', 'daytidy') }}">
                            <option value="inherit" {{ ($date_format['mode'] ?? 'inherit') === 'inherit' ? 'selected' : '' }}>{!! esc_html__('Use global settings', 'daytidy') !!}</option>
                            <option value="custom" {{ ($date_format['mode'] ?? '') === 'custom' ? 'selected' : '' }}>{!! esc_html__('Custom for this view', 'daytidy') !!}</option>
                        </select>
                    </div>
                </div>
                <div class="daytidy-view-date-format-custom{{ ($date_format['mode'] ?? 'inherit') !== 'custom' ? ' daytidy-is-hidden' : '' }}" data-daytidy-date-format-custom {{ ($date_format['mode'] ?? 'inherit') !== 'custom' ? 'hidden' : '' }}>
                    <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-date-format-date">{{ esc_html__('Date Format', 'daytidy') }}</label>
                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="text" id="daytidy-view-date-format-date" name="{{ $name }}[date_format][date]" value="{!! esc_attr($date_format['date'] ?? '') !!}" placeholder="{!! esc_attr__('F j, Y', 'daytidy') !!}">
                    </div>
                    <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-date-format-time">{{ esc_html__('Time Format', 'daytidy') }}</label>
                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="text" id="daytidy-view-date-format-time" name="{{ $name }}[date_format][time]" value="{!! esc_attr($date_format['time'] ?? '') !!}" placeholder="{!! esc_attr__('g:i a', 'daytidy') !!}">
                    </div>
                    @foreach (['hour', 'day', 'month', 'year', 'other'] as $range_key)
                        <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-date-format-range-{{ $range_key }}">{{ esc_html(ucwords($range_key)) }} {{ esc_html__('Range Format', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="text" id="daytidy-view-date-format-range-{{ $range_key }}" name="{{ $name }}[date_format][range][{{ $range_key }}]" value="{!! esc_attr($date_format['range'][$range_key] ?? '') !!}">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="daytidy-vertical-tab-contents {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}" id="daytidy_view_builder_style" aria-hidden="true">
            <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('Style', 'daytidy') }}</h3>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Customize the layout and display options for this view.', 'daytidy') }}</p>
            </div>

            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-style">{{ esc_html__('Style', 'daytidy') }}</label>
                <div class="daytidy-field-control">
                    <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-style" name="{{ $name }}[style]" data-daytidy-view-style>
                        @foreach ($styles as $type => $type_styles)
                            @foreach ($type_styles as $style => $label)
                                <option value="{!! esc_attr($style) !!}" data-daytidy-view-style-type="{!! esc_attr($type) !!}" {{ $active_type === $type && $active_style === $style ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="daytidy-view-builder-section wui-stack daytidy-stack-md">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Display Options', 'daytidy') }}</h4>

                <div class="daytidy-view-display-options">
                    @foreach ($display_columns as $column)
                        <div class="daytidy-form-stack daytidy-stack-xs">
                            @foreach ($column as $key)
                                @php
                                    $label = ucwords(str_replace('_', ' ', $key));
                                @endphp
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-check-row">
                                    <input type="hidden" name="{{ $name }}[display][common][{{ $key }}]" value="0">
                                    <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="{{ $name }}[display][common][{{ $key }}]" value="1" {{ !empty($display['common'][$key]) ? 'checked' : '' }}>
                                    <span class="daytidy-view-builder-option-label">{{ esc_html($label) }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <div class="daytidy-view-type-panel{{ 'list' !== $active_type ? ' daytidy-is-hidden' : '' }}" data-daytidy-view-panel="list" {{ 'list' !== $active_type ? 'hidden' : '' }}>
                    <div class="daytidy-row">
                        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-list-image-position">{{ esc_html__('Image Position', 'daytidy') }}</label>
                            <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-list-image-position" name="{{ $name }}[display][list][image_position]">
                                @foreach (['left' => esc_html__('Left', 'daytidy'), 'right' => esc_html__('Right', 'daytidy'), 'top' => esc_html__('Top', 'daytidy')] as $value => $label)
                                    <option value="{!! esc_attr($value) !!}" {{ ($display['list']['image_position'] ?? '') === $value ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-list-excerpt-length">{{ esc_html__('Excerpt Length (words)', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number" min="0" max="120" id="daytidy-view-list-excerpt-length" aria-describedby="daytidy-view-list-excerpt-length-help" name="{{ $name }}[display][list][excerpt_length]" value="{!! esc_attr($display['list']['excerpt_length'] ?? 24) !!}">
                            <p id="daytidy-view-list-excerpt-length-help" class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ esc_html__('Set to 0 to hide the excerpt.', 'daytidy') }}</p>
                        </div>
                    </div>
                </div>

                <div class="daytidy-view-type-panel{{ 'grid' !== $active_type ? ' daytidy-is-hidden' : '' }}" data-daytidy-view-panel="grid" {{ 'grid' !== $active_type ? 'hidden' : '' }}>
                    <div class="daytidy-row">
                        <div class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-grid-columns">{{ esc_html__('Columns', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number" min="1" max="6" id="daytidy-view-grid-columns" name="{{ $name }}[display][grid][columns]" value="{!! esc_attr($display['grid']['columns'] ?? 3) !!}">
                        </div>
                        <div class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-grid-image-ratio">{{ esc_html__('Image Ratio', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="text" id="daytidy-view-grid-image-ratio" name="{{ $name }}[display][grid][image_ratio]" value="{!! esc_attr($display['grid']['image_ratio'] ?? '16/9') !!}">
                        </div>
                        <div class="daytidy-col-4 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-grid-excerpt-length">{{ esc_html__('Excerpt Length (words)', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number" min="0" max="120" id="daytidy-view-grid-excerpt-length" aria-describedby="daytidy-view-grid-excerpt-length-help" name="{{ $name }}[display][grid][excerpt_length]" value="{!! esc_attr($display['grid']['excerpt_length'] ?? 18) !!}">
                            <p id="daytidy-view-grid-excerpt-length-help" class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ esc_html__('Set to 0 to hide the excerpt.', 'daytidy') }}</p>
                        </div>
                    </div>
                </div>

                <div class="daytidy-view-type-panel{{ 'full_calendar' !== $active_type ? ' daytidy-is-hidden' : '' }}" data-daytidy-view-panel="full_calendar" {{ 'full_calendar' !== $active_type ? 'hidden' : '' }}>
                    <div class="daytidy-row">
                        <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-calendar-default-view">{{ esc_html__('Default View', 'daytidy') }}</label>
                            <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-calendar-default-view" name="{{ $name }}[display][full_calendar][default_view]">
                                @foreach ($calendar_views as $view => $label)
                                    <option value="{!! esc_attr($view) !!}" {{ ($display['full_calendar']['default_view'] ?? '') === $view ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="daytidy-col-3 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-calendar-height">{{ esc_html__('Height', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="text" id="daytidy-view-calendar-height" name="{{ $name }}[display][full_calendar][height]" value="{!! esc_attr($display['full_calendar']['height'] ?? '') !!}" placeholder="auto">
                        </div>
                        <div class="daytidy-col-3 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-calendar-aspect-ratio">{{ esc_html__('Aspect Ratio', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="text" id="daytidy-view-calendar-aspect-ratio" name="{{ $name }}[display][full_calendar][aspect_ratio]" value="{!! esc_attr($display['full_calendar']['aspect_ratio'] ?? '1.35') !!}">
                        </div>
                    </div>

                </div>
            </div>

            <div class="daytidy-view-builder-section wui-stack daytidy-stack-md">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Pagination', 'daytidy') }}</h4>
                <div class="daytidy-row">
                    <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-pagination-method">{{ esc_html__('Pagination Method', 'daytidy') }}</label>
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-pagination-method" name="{{ $name }}[pagination][method]">
                            @foreach ($pagination_methods as $method => $label)
                                <option value="{!! esc_attr($method) !!}" {{ ($pagination['method'] ?? '') === $method ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-per-page">{{ esc_html__('Offerings Per Page', 'daytidy') }}</label>
                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number" min="1" max="100" id="daytidy-view-per-page" name="{{ $name }}[pagination][per_page]" value="{!! esc_attr($pagination['per_page'] ?? 12) !!}">
                    </div>
                </div>
            </div>

            <div class="daytidy-view-builder-section wui-stack daytidy-stack-md">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('View Link', 'daytidy') }}</h4>
                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-link-target">{{ esc_html__('Open Links In', 'daytidy') }}</label>
                    <div class="daytidy-field-control">
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-link-target" name="{{ $name }}[link][target]">
                            @foreach ($link_methods as $method => $label)
                                <option value="{!! esc_attr($method) !!}" {{ ($link['target'] ?? '') === $method ? 'selected' : '' }}>{!! esc_html($label) !!}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="daytidy-view-type-panel daytidy-view-calendar-options{{ 'full_calendar' !== $active_type ? ' daytidy-is-hidden' : '' }}" data-daytidy-view-panel="full_calendar" {{ 'full_calendar' !== $active_type ? 'hidden' : '' }}>
                <div class="daytidy-field-row">
                    <span class="daytidy-field-label">{{ esc_html__('Enabled Views', 'daytidy') }}</span>
                    <div class="daytidy-cluster daytidy-cluster-md">
                        @foreach ($calendar_views as $view => $label)
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-check-row">
                                <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="{{ $name }}[display][full_calendar][enabled_views][]" value="{!! esc_attr($view) !!}" {{ in_array($view, $display['full_calendar']['enabled_views'] ?? [], true) ? 'checked' : '' }}>
                                <span class="daytidy-view-builder-option-label">{{ esc_html($label) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-check-row">
                    <input type="hidden" name="{{ $name }}[display][full_calendar][show_session_time]" value="0">
                    <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="{{ $name }}[display][full_calendar][show_session_time]" value="1" {{ !empty($display['full_calendar']['show_session_time']) ? 'checked' : '' }}>
                    <span class="daytidy-view-builder-option-label">{{ esc_html__('Show offering time', 'daytidy') }}</span>
                </label>
            </div>

        </div>

        <div class="daytidy-vertical-tab-contents {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}" id="daytidy_view_builder_filter" aria-hidden="true">
            <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html__('Filter', 'daytidy') }}</h3>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html__('Choose which offerings are included in this view.', 'daytidy') }}</p>
            </div>

            @if (count($taxonomies))
                <div class="daytidy-view-filter-group wui-stack daytidy-stack-md">
                    @foreach ($taxonomies as $taxonomy => $label)
                        @php
                            $taxonomy_filter = $filters['taxonomies'][$taxonomy] ?? ['include' => [], 'exclude' => []];
                        @endphp
                        <div class="daytidy-view-filter-card">
                            <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html($label) }}</h4>
                            <div class="daytidy-row">
                                <div class="daytidy-col-6">
                                    {!! \DayTidy\Form::autosuggest([
                                        'source' => $taxonomy,
                                        'name' => $name . '[filters][taxonomies][' . $taxonomy . '][include]',
                                        'id' => 'daytidy-view-' . $taxonomy . '-include',
                                        'label' => esc_html__('Include', 'daytidy'),
                                        'values' => $taxonomy_filter['include'] ?? [],
                                        'placeholder' => esc_html__('Search terms', 'daytidy'),
                                    ]) !!}
                                </div>
                                <div class="daytidy-col-6">
                                    {!! \DayTidy\Form::autosuggest([
                                        'source' => $taxonomy,
                                        'name' => $name . '[filters][taxonomies][' . $taxonomy . '][exclude]',
                                        'id' => 'daytidy-view-' . $taxonomy . '-exclude',
                                        'label' => esc_html__('Exclude', 'daytidy'),
                                        'values' => $taxonomy_filter['exclude'] ?? [],
                                        'placeholder' => esc_html__('Search terms', 'daytidy'),
                                    ]) !!}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="daytidy-view-filter-card">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Users', 'daytidy') }}</h4>
                <div class="daytidy-row">
                    <div class="daytidy-col-6">
                        {!! \DayTidy\Form::autosuggest([
                            'source' => 'users',
                            'name' => $name . '[filters][users][include]',
                            'id' => 'daytidy-view-users-include',
                            'label' => esc_html__('Include', 'daytidy'),
                            'values' => $filters['users']['include'] ?? [],
                            'placeholder' => esc_html__('Search users', 'daytidy'),
                        ]) !!}
                    </div>
                    <div class="daytidy-col-6">
                        {!! \DayTidy\Form::autosuggest([
                            'source' => 'users',
                            'name' => $name . '[filters][users][exclude]',
                            'id' => 'daytidy-view-users-exclude',
                            'label' => esc_html__('Exclude', 'daytidy'),
                            'values' => $filters['users']['exclude'] ?? [],
                            'placeholder' => esc_html__('Search users', 'daytidy'),
                        ]) !!}
                    </div>
                </div>
            </div>

            <div class="daytidy-view-filter-card">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Repeat Types', 'daytidy') }}</h4>
                <div class="daytidy-row">
                    <div class="daytidy-col-6">
                        <span class="daytidy-field-label">{{ esc_html__('Include', 'daytidy') }}</span>
                        <div class="daytidy-form-stack daytidy-stack-xs">
                            @foreach ($repeat_types as $repeat => $label)
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-check-row">
                                    <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="{{ $name }}[filters][repeat_types][include][]" value="{!! esc_attr($repeat) !!}" {{ in_array($repeat, $filters['repeat_types']['include'] ?? [], true) ? 'checked' : '' }}>
                                    <span class="daytidy-view-builder-option-label">{{ esc_html($label) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="daytidy-col-6">
                        <span class="daytidy-field-label">{{ esc_html__('Exclude', 'daytidy') }}</span>
                        <div class="daytidy-form-stack daytidy-stack-xs">
                            @foreach ($repeat_types as $repeat => $label)
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-check-row">
                                    <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="{{ $name }}[filters][repeat_types][exclude][]" value="{!! esc_attr($repeat) !!}" {{ in_array($repeat, $filters['repeat_types']['exclude'] ?? [], true) ? 'checked' : '' }}>
                                    <span class="daytidy-view-builder-option-label">{{ esc_html($label) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @if (count($custom_fields))
                <div class="daytidy-view-filter-group wui-stack daytidy-stack-md">
                    <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Custom Fields', 'daytidy') }}</h3>
                    @foreach ($custom_fields as $field_id => $field)
                        @php
                            $field_filter = $filters['custom_fields'][$field_id] ?? [];
                            $field_type = $field['type'] ?? 'text';
                            $field_label = $field['label'] ?? sprintf(esc_html__('Field %s', 'daytidy'), $field_id);
                            $field_options = isset($field['options']) && is_array($field['options']) ? $field['options'] : [];
                            $field_selected_values = isset($field_filter['values']) && is_array($field_filter['values']) ? array_map('strval', $field_filter['values']) : [];
                        @endphp
                        <div class="daytidy-view-filter-card daytidy-view-custom-field" data-daytidy-custom-field-type="{{ esc_attr($field_type) }}">
                            <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html($field_label) }} <span class="daytidy-muted">({{ esc_html($field_type) }})</span></h4>
                            <input type="hidden" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][type]" value="{!! esc_attr($field_type) !!}">

                            @if ($field_type === 'number')
                                <input type="hidden" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][operator]" value="between">
                                <div class="daytidy-row">
                                    <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-field-{{ $field_id }}-min">{{ esc_html__('Minimum', 'daytidy') }}</label>
                                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number" id="daytidy-view-field-{{ $field_id }}-min" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][min]" value="{!! esc_attr($field_filter['min'] ?? '') !!}">
                                    </div>
                                    <div class="daytidy-col-6 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-field-{{ $field_id }}-max">{{ esc_html__('Maximum', 'daytidy') }}</label>
                                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number" id="daytidy-view-field-{{ $field_id }}-max" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][max]" value="{!! esc_attr($field_filter['max'] ?? '') !!}">
                                    </div>
                                </div>
                            @elseif (in_array($field_type, ['select', 'radio', 'checkbox'], true))
                                <div class="daytidy-row">
                                    <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-field-{{ $field_id }}-operator">{{ esc_html__('Mode', 'daytidy') }}</label>
                                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-field-{{ $field_id }}-operator" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][operator]">
                                            <option value="in" {{ ($field_filter['operator'] ?? 'in') === 'in' ? 'selected' : '' }}>{!! esc_html__('Include', 'daytidy') !!}</option>
                                            <option value="not_in" {{ ($field_filter['operator'] ?? '') === 'not_in' ? 'selected' : '' }}>{!! esc_html__('Exclude', 'daytidy') !!}</option>
                                        </select>
                                    </div>
                                    <div class="daytidy-col-8">
                                        <div class="daytidy-view-field-values daytidy-admin-fields-gap" role="group" aria-labelledby="daytidy-view-field-{{ $field_id }}-values-label">
                                            <span class="daytidy-field-label" id="daytidy-view-field-{{ $field_id }}-values-label">{{ esc_html__('Values', 'daytidy') }}</span>
                                            <div class="daytidy-row">
                                                @foreach ($field_options as $option_value => $option_label)
                                                    <div class="daytidy-col-12">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-check-row" for="daytidy-view-field-{{ $field_id }}-value-{{ $loop->index }}">
                                                            <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" id="daytidy-view-field-{{ $field_id }}-value-{{ $loop->index }}" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][values][]" value="{!! esc_attr($option_value) !!}" {{ in_array((string) $option_value, $field_selected_values, true) ? 'checked' : '' }}>
                                                            <span class="daytidy-view-builder-option-label">{{ esc_html($option_label) }}</span>
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @elseif ($field_type === 'agreement')
                                <input type="hidden" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][operator]" value="eq">
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-field-{{ $field_id }}-value">{{ esc_html__('Value', 'daytidy') }}</label>
                                <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-view-field-{{ $field_id }}-value" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][value]">
                                    <option value="">{!! esc_html__('Any', 'daytidy') !!}</option>
                                    <option value="1" {{ ($field_filter['value'] ?? '') === '1' ? 'selected' : '' }}>{!! esc_html__('Accepted', 'daytidy') !!}</option>
                                    <option value="0" {{ ($field_filter['value'] ?? '') === '0' ? 'selected' : '' }}>{!! esc_html__('Not accepted', 'daytidy') !!}</option>
                                </select>
                            @else
                                <input type="hidden" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][operator]" value="contains">
                                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-view-field-{{ $field_id }}-value">{{ esc_html__('Contains', 'daytidy') }}</label>
                                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="text" id="daytidy-view-field-{{ $field_id }}-value" name="{{ $name }}[filters][custom_fields][{{ $field_id }}][value]" value="{!! esc_attr($field_filter['value'] ?? '') !!}">
                                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ esc_html__('Enter plain text to search inside this custom field. Partial matches are supported, and leaving it empty disables this filter.', 'daytidy') }}</p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
