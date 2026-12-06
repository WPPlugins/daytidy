<?php
defined('ABSPATH') || exit;

/**
 * @var string $label
 * @var string $expanded_label
 * @var bool $open
 * @var string $class
 * @var string $icon
 * @var \Illuminate\Support\HtmlString $slot
 */
?>
<details class="daytidy-disclosure {{ $class ?? '' }} {{ !empty($expanded_label) ? 'daytidy-disclosure--toggle-label' : '' }} {{ !empty($open) ? 'daytidy-is-expanded' : '' }}" data-daytidy-disclosure @if (!empty($open)) open @endif>
    <summary>
        <span class="daytidy-disclosure-label-closed">{{ $label }}</span>
        @if (!empty($expanded_label)) <span class="daytidy-disclosure-label-open">{{ $expanded_label }}</span> @endif
        <span class="wui daytidy-icon-scope daytidy-disclosure-icon" aria-hidden="true"><span class="wui-icon wui-icon--{{ esc_attr(sanitize_html_class($icon ?? 'down-arrow-s')) }}"></span></span>
    </summary>
    <div class="daytidy-disclosure-content">{!! $slot !!}</div>
</details>
