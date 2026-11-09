<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-locations">
    <ul class="daytidy-ul">
        @foreach ($locations as $location)
        <li class="daytidy-single-offering-detail-item {{ $location->isPrimary() ? 'daytidy-primary-term daytidy-primary-location' : '' }}">
            @if (\DayTidy\SingleOffering\Context::current())
                @php($image_id = $location->imageId())
                @php($detail_image = $image_id ? $location->image($image_id, 'thumbnail', ['class' => 'daytidy-single-offering-detail-image', 'alt' => '']) : '')
                <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true">
                    @if ($detail_image)
                        {!! $detail_image !!}
                    @else
                        <i class="wui-icon wui-icon--location daytidy-fe-icon"></i>
                    @endif
                </span>
            @endif
            @if (\DayTidy\SingleOffering\Context::current())
                <div class="daytidy-single-offering-detail-content">
            @endif
            @if (!\DayTidy\SingleOffering\Context::current() && ($image_id = $location->imageId()))
                {!! $location->image($image_id, 'thumbnail') !!}
            @endif
            <h4 class="daytidy-single-offering-detail-title {{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! esc_html($location->name()) !!}</h4>
            <p class="daytidy-single-offering-detail-description {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{!! esc_html($location->description()) !!}</p>
            <ul class="daytidy-ul">
                @if ($address = $location->address())
                <li class="daytidy-seg-list-item daytidy-location-address">
                    <span class="daytidy-seg-list-item-label daytidy-location-label">{!! esc_html__('Address', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-location-value">{!! esc_html($address) !!}</span>
                </li>
                @endif
                @if ($url = $location->url())
                <li class="daytidy-seg-list-item daytidy-location-url">
                    <span class="daytidy-seg-list-item-label daytidy-location-label">{!! esc_html__('Website', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-location-value">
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
