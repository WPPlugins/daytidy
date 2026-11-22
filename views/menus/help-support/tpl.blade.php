<?php defined('ABSPATH') || exit; ?>

@extends('layouts.default')

@section('subject')
{!! esc_html__('Help & Support', 'daytidy') !!}
@endsection

@section('content')
<div class="daytidy-help-support daytidy-help-support-layout daytidy-metabox-stuck">
    <ul class="daytidy-vertical-tabs daytidy-help-support-tabs {{ \DayTidy\Html::get_daytidy_class('vertical-tabs') }}">
        @foreach ((array) ($tabs['tabs'] ?? []) as $tab)
            @php
                $tab_key = (string) ($tab['key'] ?? '');
                $tab_label = (string) ($tab['label'] ?? '');
                $tab_selected = ($tabs['selected'] ?? 'overview') === $tab_key;
            @endphp
            @if ($tab_key === '' || $tab_label === '')
                @continue
            @endif
            <li>
                <a
                    class="daytidy-vertical-tab daytidy-help-support-tab daytidy-help-support-tab-{{ esc_attr(sanitize_html_class($tab_key)) }} {{ $tab_selected ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab') }}"
                    href="{!! esc_url(add_query_arg('tab', $tab_key, $tabs['url'] ?? admin_url('admin.php?page=daytidy-help-support'))) !!}"
                    aria-current="{{ $tab_selected ? 'page' : 'false' }}"
                    data-daytidy-vertical-tab-link="page"
                >
                    @include('partials.tab-icon', ['icon' => $tab['icon'] ?? '', 'key' => $tab_key])
                    <span class="daytidy-help-tab-label">{!! esc_html($tab_label) !!}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="daytidy-vertical-tab-contents-wrapper daytidy-help-support-content daytidy-admin-surface">
        @php
            $help_tab_intros = [
                'overview' => [__('Overview', 'daytidy'), __('Find support resources and review your site at a glance.', 'daytidy')],
                'faq' => [__('FAQ', 'daytidy'), __('Find answers to common setup and booking questions.', 'daytidy')],
                'shortcodes' => [__('Shortcodes', 'daytidy'), __('Find and copy shortcodes for offering sections, saved views, and booking pages.', 'daytidy')],
                'system-status' => [__('System Status', 'daytidy'), __('Review checks that help keep DayTidy working correctly.', 'daytidy')],
                'debug-info' => [__('Debug Info', 'daytidy'), __('Copy diagnostic details to share with DayTidy support.', 'daytidy')],
                'tools' => [__('Tools', 'daytidy'), __('Access support resources and copy site information.', 'daytidy')],
            ];
            $help_intro = $help_tab_intros[$tabs['selected'] ?? 'overview'] ?? $help_tab_intros['overview'];
        @endphp
        <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html($help_intro[0]) }}</h2>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html($help_intro[1]) }}</p>
        </div>
        <div class="daytidy-help-support-page-body">
            {!! $content !!}
        </div>
    </div>
</div>
@endsection
