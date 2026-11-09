<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-presenters">
    <ul class="daytidy-ul">
        @foreach ($presenters as $presenter)
        <li class="daytidy-single-offering-detail-item {{ $presenter->isPrimary() ? 'daytidy-primary-term daytidy-primary-presenter' : '' }}">
            @if (\DayTidy\SingleOffering\Context::current())
                @php($image_id = $presenter->imageId())
                @php($detail_image = $image_id ? $presenter->image($image_id, 'thumbnail', ['class' => 'daytidy-single-offering-detail-image', 'alt' => '']) : '')
                <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true">
                    @if ($detail_image)
                        {!! $detail_image !!}
                    @else
                        <i class="wui-icon wui-icon--license-third-party daytidy-fe-icon"></i>
                    @endif
                </span>
            @endif
            @if (\DayTidy\SingleOffering\Context::current())
                <div class="daytidy-single-offering-detail-content">
            @endif
            @if (!\DayTidy\SingleOffering\Context::current() && ($image_id = $presenter->imageId()))
                {!! $presenter->image($image_id, 'thumbnail') !!}
            @endif
            <h4 class="daytidy-single-offering-detail-title {{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{!! esc_html($presenter->name()) !!}</h4>
            <p class="daytidy-single-offering-detail-description {{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{!! esc_html($presenter->description()) !!}</p>
            <ul class="daytidy-ul">
                @if ($job_title = $presenter->jobTitle())
                <li class="daytidy-seg-list-item daytidy-presenter-job-title">
                    <span class="daytidy-seg-list-item-label daytidy-presenter-label">{!! esc_html__('Job Title', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-presenter-value">{!! esc_html($job_title) !!}</span>
                </li>
                @endif
                @if ($tel = $presenter->tel())
                <li class="daytidy-seg-list-item daytidy-presenter-tel">
                    <span class="daytidy-seg-list-item-label daytidy-presenter-label">{!! esc_html__('Tel', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-presenter-value">{!! esc_html($tel) !!}</span>
                </li>
                @endif
                @if ($email = $presenter->email())
                <li class="daytidy-seg-list-item daytidy-presenter-email">
                    <span class="daytidy-seg-list-item-label daytidy-presenter-label">{!! esc_html__('Email', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-presenter-value"><a class="daytidy-single-offering-detail-link" href="mailto:{!! esc_attr($email) !!}">{!! esc_html($email) !!}</a></span>
                </li>
                @endif
                @if ($url = $presenter->url())
                <li class="daytidy-seg-list-item daytidy-presenter-url">
                    <span class="daytidy-seg-list-item-label daytidy-presenter-label">{!! esc_html__('Website', 'daytidy') !!}: </span>
                    <span class="daytidy-seg-list-item-value daytidy-presenter-value">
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
