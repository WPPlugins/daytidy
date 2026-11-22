<div class="daytidy-row daytidy-gap-20px">
    <div class="daytidy-col-12 wui-stack daytidy-stack-lg">
        <section class="wui-card wui-stack" id="daytidy-ai-stop-access">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Turn off public booking access', 'daytidy') }}</h2>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Turning off public booking access also turns off the public discovery link. Your existing bookings stay available in DayTidy.', 'daytidy') }}</p>
            @if($data['public']['enabled'])
                @include('menus.ai-agents.action', ['action' => 'public-disable', 'label' => $sections['public']['disable'], 'danger' => true])
            @else
                <div>{!! \Webilia\UI\Badge::render(['label' => __('AI access is off', 'daytidy'), 'tone' => 'neutral']) !!}</div>
            @endif
        </section>
        @if($data['pro'])
            <section class="wui-card wui-stack">
                <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Reset guest signing keys', 'daytidy') }}</h2>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Resetting turns off public booking access and discovery, and expires existing guest links. Turn public booking access back on to accept new requests.', 'daytidy') }}</p>
                @include('menus.ai-agents.action', ['action' => 'rotate', 'label' => __('Reset guest signing keys', 'daytidy'), 'danger' => true])
            </section>
        @endif
    </div>
</div>

@if($data['pro'])
    @include('menus.ai-agents.audit')
@else
    <section class="wui-card wui-stack">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Recent connection activity', 'daytidy') }}</h2>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('With active DayTidy Pro access, you can review connection activity such as guest booking activity and access changes.', 'daytidy') }}</p>
    </section>
@endif
