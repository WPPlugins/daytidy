<?php defined('ABSPATH') || exit; ?>

@if (\DayTidy\SingleOffering\Context::current())
    <div class="daytidy-single-offering-detail-item daytidy-single-offering-information-item">
        <div class="daytidy-single-offering-detail-content">
            <a class="daytidy-seg-link daytidy-seg-information-link {{ \DayTidy\Html::get_daytidy_class(['button', 'button--secondary'], 'fe')}}" href="{{ esc_url($link) }}" target="{{ esc_attr($target) }}" rel="noopener noreferrer">
                <span class="daytidy-single-offering-information-icon wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon wui-icon--link-square daytidy-fe-icon"></i></span>
                {{ $title }}
            </a>
        </div>
    </div>
@else
    <a class="daytidy-seg-link daytidy-seg-information-link" href="{{ esc_url($link) }}" target="{{ esc_attr($target) }}" rel="noopener noreferrer">{{ $title }}</a>
@endif
