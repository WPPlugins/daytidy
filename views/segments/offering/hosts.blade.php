<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-hosts">
    <ul class="daytidy-ul">
        @foreach ($hosts as $host)
        <li class="daytidy-single-offering-detail-item {{ $host->isPrimary() ? 'daytidy-primary-term daytidy-primary-host' : '' }}">
            @if (\DayTidy\SingleOffering\Context::current())
                @php($image_id = $host->imageId())
                @php($detail_image = $image_id ? $host->image($image_id, 'thumbnail', ['class' => 'daytidy-single-offering-detail-image', 'alt' => '']) : '')
                <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true">
                    @if ($detail_image)
                        {!! $detail_image !!}
                    @else
                        <i class="wui-icon wui-icon--account daytidy-fe-icon"></i>
                    @endif
                </span>
            @endif
            @if (\DayTidy\SingleOffering\Context::current())
                <div class="daytidy-single-offering-detail-content">
            @endif
            @if (!\DayTidy\SingleOffering\Context::current() && ($image_id = $host->imageId()))
                {!! $host->image($image_id, 'thumbnail') !!}
            @endif
            <h4 class="daytidy-single-offering-detail-title {{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! esc_html($host->name()) !!}</h4>
            <p class="daytidy-single-offering-detail-description {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{!! esc_html($host->description()) !!}</p>
            <ul class="daytidy-ul">
                @if ($tel = $host->tel())
                <li class="daytidy-seg-list-item daytidy-host-tel">
                    <span class="daytidy-seg-list-item-label daytidy-host-label">{!! esc_html__('Tel', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-host-value">{!! esc_html($tel) !!}</span>
                </li>
                @endif
                @if ($email = $host->email())
                <li class="daytidy-seg-list-item daytidy-host-email">
                    <span class="daytidy-seg-list-item-label daytidy-host-label">{!! esc_html__('Email', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-host-value"><a class="daytidy-single-offering-detail-link" href="mailto:{!! esc_attr($email) !!}">{!! esc_html($email) !!}</a></span>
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
