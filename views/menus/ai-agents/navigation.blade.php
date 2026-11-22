<?php defined('ABSPATH') || exit; ?>

@php
    $agent_sections = \DayTidy\Menu\Menus\AiAgents::tabs();
    $selected_section = \DayTidy\Menu\Menus\AiAgents::section();
@endphp
<ul class="daytidy-vertical-tabs daytidy-settings-vertical-tabs daytidy-ai-agents-tabs" role="tablist" aria-label="{{ __('AI Agents', 'daytidy') }}" aria-orientation="vertical" data-daytidy-section-parameter="{{ ($_GET['page'] ?? '') === 'daytidy-ai' ? 'tab' : 'section' }}">
    @foreach ($agent_sections as $section_key => $section_item)
        @php $section_active = $selected_section === $section_key; @endphp
        <li role="presentation">
            <a class="daytidy-vertical-tab daytidy-settings-vertical-tab daytidy-focus-ring {{ $section_active ? 'daytidy-is-active' : '' }}"
                id="daytidy-ai-agents-link-{{ esc_attr($section_key) }}"
                href="{!! esc_url(\DayTidy\Menu\Menus\AiAgents::url($section_key)) !!}"
                role="tab" aria-selected="{{ $section_active ? 'true' : 'false' }}" tabindex="0"
                aria-controls="daytidy-ai-agents-{{ esc_attr($section_key) }}"
                data-daytidy-vertical-tab-link="url" data-daytidy-section="{{ esc_attr($section_key) }}">
                @include('partials.tab-icon', ['icon' => $section_item['icon'], 'key' => $section_key])
                <span class="daytidy-settings-tab-label">{{ $section_item['title'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
