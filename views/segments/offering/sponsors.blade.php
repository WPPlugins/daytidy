<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-sponsors">
    <ul class="daytidy-ul">
        @foreach ($sponsors as $sponsor)
        <li class="daytidy-single-offering-detail-item {{ $sponsor->isPrimary() ? 'daytidy-primary-term daytidy-primary-sponsor' : '' }}">
            @if (\DayTidy\SingleOffering\Context::current())
                @php($image_id = $sponsor->imageId())
                @php($detail_image = $image_id ? $sponsor->image($image_id, 'thumbnail', ['class' => 'daytidy-single-offering-detail-image', 'alt' => '']) : '')
                <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true">
                    @if ($detail_image)
                        {!! $detail_image !!}
                    @else
                        <i class="wui-icon wui-icon--money-security daytidy-fe-icon"></i>
                    @endif
                </span>
            @endif
            @if (\DayTidy\SingleOffering\Context::current())
                <div class="daytidy-single-offering-detail-content">
            @endif
            @if (!\DayTidy\SingleOffering\Context::current() && ($image_id = $sponsor->imageId()))
                {!! $sponsor->image($image_id, 'thumbnail') !!}
            @endif
            <h4 class="daytidy-single-offering-detail-title {{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! esc_html($sponsor->name()) !!}</h4>
            <p class="daytidy-single-offering-detail-description {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{!! esc_html($sponsor->description()) !!}</p>
            <ul class="daytidy-ul">
                @if ($url = $sponsor->url())
                <li class="daytidy-seg-list-item daytidy-sponsor-url">
                    <span class="daytidy-seg-list-item-label daytidy-sponsor-label">{!! esc_html__('Website', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-sponsor-value">
                        <a class="daytidy-single-offering-detail-link" href="{!! esc_url($url) !!}" target="_blank">{!! esc_html($url) !!}</a>
                    </span>
                </li>
                @endif
            </ul>
            @if (\DayTidy\SingleOffering\Context::current())
                </div>
            @endif
        </li>
        @endforeach
    </ul>
</div>
