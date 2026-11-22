@php
    $can_enable = in_array($connection['state'], $section['enableStates'], true);
    $can_check_discovery = $kind === 'a2a' && $connection['state'] === 'available';
@endphp
<section class="wui-card wui-stack">
    <div class="wui-inline">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ $section['title'] }}</h2>
        {!! \Webilia\UI\Badge::render([
            'label' => $statuses[$connection['state']] ?? __('Unavailable', 'daytidy'),
            'tone' => $connection['state'] === 'available' ? 'success' : 'neutral',
        ]) !!}
    </div>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">
        {{ $section['help'] }}
    </p>

    @if($kind === 'a2a' && $healthFeedback && !$async)
        {!! \Webilia\UI\Notice::render([
            'tone' => $healthFeedback[0] ? 'success' : 'warning',
            'message' => $healthFeedback[1],
        ]) !!}
    @endif

    @if($connection['enabled'] || $can_enable || $can_check_discovery)
        <div class="daytidy-cluster">
            @if($connection['enabled'])
                @if($kind === 'public')
                    <a href="{!! esc_url($tabUrls['security-activity'] . '#daytidy-ai-stop-access') !!}">{{ __('Manage how to turn off access', 'daytidy') }}</a>
                @else
                    @include('menus.ai-agents.action', ['action' => $kind . '-disable', 'label' => $section['disable'], 'danger' => false])
                @endif
            @elseif($can_enable)
                @include('menus.ai-agents.action', ['action' => $kind . '-enable', 'label' => $section['enable'], 'danger' => false, 'primary' => true])
            @endif
            @if($can_check_discovery)
                @include('menus.ai-agents.action', ['action' => 'a2a-health', 'label' => __('Check discovery link', 'daytidy'),
                    'hint' => __('Tests your public link and connection details.', 'daytidy'), 'danger' => false])
            @endif
        </div>
    @endif

    @include('menus.ai-agents.advanced')
</section>
