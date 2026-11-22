<?php defined('ABSPATH') || exit; ?>
@php
    $status_tone = ['publish' => 'success', 'pending' => 'warning', 'trash' => 'danger'][$post->post_status] ?? 'neutral';
    $view_url = $post->post_status === 'publish' ? get_permalink($post) : '';
    if (in_array($post->post_status, ['draft', 'pending', 'future'], true) && current_user_can('edit_post', $post->ID)) {
        $view_url = get_preview_post_link($post);
    }
    $title = trim((string) get_the_title($post));
    $display_title = $title !== '' ? $title : __('No Title', 'daytidy');
@endphp
<li class="daytidy-fe-dashboard-offering" id="daytidy-dashboard-item-{{ esc_attr($post->ID) }}">
    <div class="daytidy-fe-dashboard-offering-copy">
        @if (\DayTidy\Capabilities::canManageOffering($post->ID))
            <a class="daytidy-fe-heading-4 daytidy-dashboard-edit-link" href="{!! esc_url($dashboard->link(['id' => $post->ID])) !!}">{!! esc_html($display_title) !!}</a>
        @else
            <span class="daytidy-fe-heading-4">{!! esc_html($display_title) !!}</span>
        @endif
    </div>
    <div class="daytidy-fe-dashboard-offering-status">
        <span class="wui-badge {{ $status_tone !== 'neutral' ? 'wui-badge--' . esc_attr($status_tone) : '' }} daytidy-dashboard-status">{{ esc_html($status->label) }}</span>
    </div>
    <div class="daytidy-dashboard-item-actions">
        @if (\DayTidy\Capabilities::canManageOffering($post->ID))
            <a class="wui-button wui-button--tertiary wui-button--icon daytidy-dashboard-edit" href="{!! esc_url($dashboard->link(['id' => $post->ID])) !!}" aria-label="{{ esc_attr__('Edit offering', 'daytidy') }}">
                <span class="wui daytidy-icon-scope"><i class="wui-icon daytidy-fe-icon wui-icon--pencil-edit" aria-hidden="true"></i></span>
            </a>
        @endif
        @if ($view_url)
            <a class="wui-button wui-button--tertiary wui-button--icon daytidy-dashboard-view" href="{!! esc_url($view_url) !!}" target="_blank" rel="noopener noreferrer" aria-label="{{ esc_attr__('View offering', 'daytidy') }}">
                <span class="wui daytidy-icon-scope"><i class="wui-icon daytidy-fe-icon wui-icon--eye" aria-hidden="true"></i></span>
            </a>
        @endif
        @if (\DayTidy\Capabilities::canDeleteOffering($post->ID))
            <button type="button" class="wui-button wui-button--tertiary wui-button--icon daytidy-dashboard-delete" data-id="{{ esc_attr($post->ID) }}" data-confirm="0" aria-label="{{ esc_attr__('Delete offering', 'daytidy') }}">
                <span class="wui daytidy-icon-scope"><i class="wui-icon daytidy-fe-icon wui-icon--delete" aria-hidden="true"></i></span>
            </button>
        @endif
    </div>
</li>
