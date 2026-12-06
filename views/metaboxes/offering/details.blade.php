<?php
defined('ABSPATH') || exit;

/**
 * @var int $post_id
 * @var array<string, mixed> $tabs
 * @var array<string, mixed> $tab_sections
 * @var bool $more_options_open
 * @var array<string, mixed> $data
 */
?>

<div class="wui daytidy-ui daytidy-metabox daytidy-metabox-stuck">
    @php
        $is_existing_offering = $post_id > 0 && get_post_status($post_id) !== 'auto-draft';
        $stored_type = array_key_exists('daytidy_offering_type', $data)
            ? \DayTidy\Data\OfferingTypes::normalize((string) $data['daytidy_offering_type'])
            : ($is_existing_offering ? \DayTidy\Data\OfferingTypes::DEFAULT : null);
        $offering_type_options = \DayTidy\Verticals\Registry::enabledOptions(null, $stored_type);
        $offering_type = $stored_type ?: (array_key_first($offering_type_options) ?: \DayTidy\Data\OfferingTypes::DEFAULT);
    @endphp

    @include('partials.offering-type-selector', [
        'id' => 'daytidy-offering-type',
        'post_id' => $post_id,
        'data' => $data,
        'type' => $offering_type,
        'class' => 'daytidy-offering-type-context-backend',
    ])

    <ul class="daytidy-vertical-tabs {{ \DayTidy\Html::get_daytidy_class('vertical-tabs', 'admin') }}">
        @foreach ($tab_sections['primary'] as $tab)
            @include('metaboxes.offering.details-tab', ['tab' => $tab, 'tabs' => $tabs, 'offering_type' => $offering_type])
        @endforeach
        @if ($tab_sections['more'])
            <li class="daytidy-offering-more-options-group">
                @component('components.disclosure', [
                    'label' => __('More options', 'daytidy'),
                    'expanded_label' => __('Less options', 'daytidy'),
                    'open' => $more_options_open,
                    'class' => 'daytidy-disclosure--vertical-tabs',
                    'icon' => 'add-plus-s',
                ])
                    <ul>
                        @foreach ($tab_sections['more'] as $tab)
                            @include('metaboxes.offering.details-tab', ['tab' => $tab, 'tabs' => $tabs, 'offering_type' => $offering_type])
                        @endforeach
                    </ul>
                @endcomponent
            </li>
        @endif
    </ul>

    <div class="daytidy-vertical-tab-contents-wrapper {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents-wrapper', 'admin') }}">
        @foreach ($tabs['tabs'] as $tab)
        @php
            $type_visible = trim((string) ($tab['type_visible'] ?? ''));
            $visible_types = array_filter(array_map('trim', explode(',', $type_visible)));
            $is_type_hidden = count($visible_types) && !in_array($offering_type, $visible_types, true);
        @endphp
        <div
            class="daytidy-vertical-tab-contents {{ $tabs['selected'] === $tab['key'] ? 'daytidy-is-active' : '' }} {{ $is_type_hidden ? 'daytidy-is-hidden' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}"
            id="daytidy_interactive_details_content_{{ $tab['key'] }}"
            @if ($type_visible !== '') data-daytidy-offering-type-visible="{{ esc_attr($type_visible) }}" @endif
            aria-hidden="{{ $is_type_hidden || $tabs['selected'] !== $tab['key'] ? 'true' : 'false' }}"
            @if ($is_type_hidden) hidden @endif
        >
            {!! call_user_func_array($tab['callback'], ['post_id' => $post_id]) !!}
        </div>
        @endforeach
    </div>

</div>
