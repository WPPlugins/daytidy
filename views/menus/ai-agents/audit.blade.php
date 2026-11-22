@php
    $eventLabels = [
        'agent_enable' => __('AI access turned on', 'daytidy'), 'agent_disable' => __('AI access turned off', 'daytidy'),
        'a2a_enable' => __('Discovery link published', 'daytidy'), 'a2a_disable' => __('Discovery link turned off', 'daytidy'),
        'key_rotate' => __('Site credentials reset', 'daytidy'),
    ];
    $outcomeLabels = [
        'allowed' => __('Allowed', 'daytidy'), 'denied' => __('Denied', 'daytidy'),
        'approved' => __('Approved', 'daytidy'), 'revoked' => __('Revoked', 'daytidy'),
        'expired' => __('Expired', 'daytidy'), 'manual_review' => __('Needs review', 'daytidy'),
    ];
@endphp

<section class="wui-card">
    <div class="wui-stack">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Recent connection activity', 'daytidy') }}</h2>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Review guest booking activity and changes to AI access. Open an entry for details to share with support.', 'daytidy') }}</p>
        <div class="wui-stack daytidy-ai-activity-list">
            @forelse($data['audit'] as $event)
                <details class="wui-panel daytidy-ai-activity-entry">
                    <summary class="daytidy-ai-activity-toggle daytidy-focus-ring daytidy-cursor-pointer">
                        <span class="daytidy-ai-activity-summary">
                            <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ $eventLabels[$event['action']] ?? __('Other connection activity', 'daytidy') }}</strong>
                            <time class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}" datetime="{{ gmdate('c', $event['time']) }}">{{ wp_date(get_option('date_format') . ' ' . get_option('time_format'), $event['time']) }}</time>
                            {!! \Webilia\UI\Badge::render(['label' => $outcomeLabels[$event['outcome']] ?? __('Recorded', 'daytidy'), 'tone' => 'neutral']) !!}
                        </span>
                    </summary>
                    <div class="wui-stack daytidy-ai-activity-details">
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ sprintf(__('Activity code: %1$s (%2$s)', 'daytidy'), $event['action'], $event['outcome']) }}</p>
                        @if(!empty($event['reason']))
                            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ sprintf(__('Error code: %s', 'daytidy'), $event['reason']) }}</p>
                        @endif
                        <dl class="daytidy-ai-activity-references">
                            @foreach([
                                'request_id' => __('Request ID', 'daytidy'),
                                'operation_id' => __('Operation ID', 'daytidy'),
                            ] as $key => $label)
                                @if(!empty($event[$key]))
                                    <dt>{{ $label }}</dt>
                                    <dd>{!! \DayTidy\Form::copyableCode([
                                        'value' => $event[$key],
                                        'copy_label' => sprintf(__('Copy %s', 'daytidy'), $label),
                                    ]) !!}</dd>
                                @endif
                            @endforeach
                        </dl>
                    </div>
                </details>
            @empty
                {!! \DayTidy\EmptyState::info(esc_html__('Guest booking activity and access changes will appear here.', 'daytidy')) !!}
            @endforelse
        </div>
    </div>
</section>
