<?php defined('ABSPATH') || exit; ?>

@php
    $tab_icon_key = sanitize_key((string) ($key ?? ''));
    $tab_icon_class = trim((string) ($icon ?? ''));
    $tab_icon_map = [
        'offering_data' => 'wui-icon--layout',
        'category' => 'wui-icon--tag',
        'categories' => 'wui-icon--tag',
        'presenter' => 'wui-icon--license-third-party',
        'presenters' => 'wui-icon--license-third-party',
        'sponsor' => 'wui-icon--money-security',
        'sponsors' => 'wui-icon--money-security',
        'agenda' => 'wui-icon--list-view',
        'admin' => 'wui-icon--account',
        'offering_host' => 'wui-icon--account',
        'primary_booker' => 'wui-icon--identity-card',
        'registrant' => 'wui-icon--identity-card',
        'custom' => 'wui-icon--bubble-chat-question',
    ];

    if (preg_match('/\\b(wui-icon--[a-z0-9-]+)\\b/i', $tab_icon_class, $matches))
    {
        $tab_icon_class = $matches[1];
    }
    else
    {
        $tab_icon_class = $tab_icon_map[$tab_icon_key] ?? 'wui-icon--general';
    }
@endphp

<span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} {{ esc_attr($tab_icon_class) }}" aria-hidden="true"></span></span>
