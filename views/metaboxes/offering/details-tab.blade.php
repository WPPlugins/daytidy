<?php
defined('ABSPATH') || exit;

/**
 * @var array<string, mixed> $tab
 * @var array<string, mixed> $tabs
 * @var string $offering_type
 */
?>

@php
    $type_visible = trim((string) ($tab['type_visible'] ?? ''));
    $visible_types = array_filter(array_map('trim', explode(',', $type_visible)));
    $is_type_hidden = count($visible_types) && !in_array($offering_type, $visible_types, true);
@endphp
<li
    class="{{ $is_type_hidden ? 'daytidy-is-hidden' : '' }}"
    @if ($type_visible !== '') data-daytidy-offering-type-visible="{{ esc_attr($type_visible) }}" @endif
    @if ($is_type_hidden) hidden aria-hidden="true" @endif
>
    <a
        class="daytidy-vertical-tab daytidy-vertical-tab-{{ esc_attr(sanitize_html_class($tab['key'])) }} {{ $tabs['selected'] === $tab['key'] ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}"
        href="#daytidy_interactive_details_content_{{ $tab['key'] }}"
    >
        @include('partials.tab-icon', ['icon' => $tab['icon'] ?? '', 'key' => $tab['key'] ?? ''])
        {!! $tab['label'] !!}
    </a>
</li>
