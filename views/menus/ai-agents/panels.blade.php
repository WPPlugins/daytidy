<?php defined('ABSPATH') || exit; ?>

<div data-daytidy-ai-feedback role="status"></div>
@foreach ($agentSections as $sectionKey => $agentSection)
    @php
        $active = $tab === $sectionKey;
        $formUrl = $tabUrls[$sectionKey];
    @endphp
    <section class="daytidy-vertical-tab-contents daytidy-settings-tab-content {{ $active ? 'daytidy-is-active' : '' }}"
        id="daytidy-ai-agents-{{ esc_attr($sectionKey) }}" role="tabpanel" tabindex="-1"
        aria-labelledby="daytidy-ai-agents-link-{{ esc_attr($sectionKey) }}" aria-hidden="{{ $active ? 'false' : 'true' }}">
        <div class="daytidy-settings-panel wui-stack daytidy-stack-lg">
            <div class="daytidy-vertical-tab-intro">
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ $agentSection['title'] }}</h2>
            </div>
            @include('menus.ai-agents.content', ['tab' => $sectionKey, 'error' => $active ? $error : '', 'updated' => $active && $updated])
        </div>
    </section>
@endforeach
