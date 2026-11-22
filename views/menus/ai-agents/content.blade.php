<?php defined('ABSPATH') || exit; ?>

@php
    $statuses = [
        'available' => __('Enabled', 'daytidy'),
        'disabled' => __('Disabled', 'daytidy'),
        'https_required' => __('HTTPS is required', 'daytidy'),
        'runtime_unavailable' => __('Server requirements missing', 'daytidy'),
        'url_unavailable' => __('Site address needs attention', 'daytidy'),
        'url_changed' => __('Site address changed', 'daytidy'),
        'agent_unavailable' => __('Public booking access required', 'daytidy'),
        'a2a_disabled' => __('Disabled', 'daytidy'),
    ];
    $urlLabels = [
        'catalog' => __('Public catalog', 'daytidy'), 'rest' => __('REST resource', 'daytidy'),
        'guest' => __('Guest Booking API reference', 'daytidy'),
        'card' => __('Agent Card', 'daytidy'), 'alias' => __('Well-known Agent Card', 'daytidy'),
        'a2a' => __('A2A resource', 'daytidy'),
    ];
    $sections = [
        'public' => ['title' => __('Public booking access', 'daytidy'),
            'help' => __('Let compatible assistants find your published offerings, check availability, and show price quotes. Enable guest booking to let assistants book eligible offerings.', 'daytidy'),
            'enable' => __('Enable public booking access', 'daytidy'), 'disable' => __('Turn off public booking access', 'daytidy'),
            'enableStates' => ['disabled', 'url_changed'],
            'guide' => __('REST developer reference', 'daytidy'), 'guide_anchor' => 'rest'],
        'a2a' => ['title' => __('Help assistants find your business', 'daytidy'),
            'help' => __('Publish a connection link for compatible assistants. Turn on public booking access first, then share this link with the assistant or its provider.', 'daytidy'),
            'enable' => __('Publish discovery link', 'daytidy'), 'disable' => __('Stop publishing discovery link', 'daytidy'),
            'enableStates' => ['a2a_disabled', 'url_changed'],
            'guide' => __('A2A developer setup', 'daytidy'), 'guide_anchor' => 'a2a-discovery'],
    ];
@endphp

@if($error)
    {!! \Webilia\UI\Notice::render(['tone' => 'danger', 'message' => $error]) !!}
@elseif($updated)
    {!! \Webilia\UI\Notice::render(['tone' => 'success', 'message' => __('Your AI Agents settings were saved.', 'daytidy')]) !!}
@endif

@if($data)
    @include('menus.ai-agents.tabs.' . $tab)
@endif
