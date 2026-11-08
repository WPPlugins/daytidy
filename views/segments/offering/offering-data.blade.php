<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-offering-data">
    <ul class="daytidy-ul">
        @foreach ($items as $item)
            @if (!empty($item['is_separator']))
                <li class="daytidy-seg-offering-data-separator">
                    <h4 class="daytidy-single-offering-data-heading {{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! esc_html((string) $item['label']) !!}</h4>
                </li>
            @else
                <li class="daytidy-seg-list-item daytidy-seg-offering-data-item daytidy-seg-offering-data-item-{!! esc_attr(sanitize_html_class($item['type'] ?? 'text')) !!}">
                    <span class="daytidy-seg-list-item-label daytidy-offering-data-label">{!! esc_html((string) $item['label']) !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-offering-data-value">
                        @if (($item['value_type'] ?? '') === 'list' && is_array($item['value']))
                            <ul class="daytidy-ul daytidy-seg-offering-data-values">
                                @foreach ($item['value'] as $value)
                                    <li>{!! esc_html((string) $value) !!}</li>
                                @endforeach
                            </ul>
                        @elseif (($item['value_type'] ?? '') === 'email')
                            <a class="daytidy-single-offering-detail-link" href="mailto:{!! esc_attr((string) $item['value']) !!}">{!! esc_html((string) $item['value']) !!}</a>
                        @elseif (($item['value_type'] ?? '') === 'url')
                            <a class="daytidy-single-offering-detail-link" href="{!! esc_url((string) $item['value']) !!}" target="_blank" rel="noopener noreferrer">{!! esc_html((string) $item['value']) !!}</a>
                        @elseif (($item['value_type'] ?? '') === 'multiline')
                            {!! nl2br(esc_html((string) $item['value'])) !!}
                        @else
                            {!! esc_html((string) $item['value']) !!}
                        @endif
                    </span>
                </li>
            @endif
        @endforeach
    </ul>
</div>
