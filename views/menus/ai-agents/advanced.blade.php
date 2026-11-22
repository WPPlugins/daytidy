<details class="{{ \DayTidy\Html::get_daytidy_class('accordion') }}">
    @include('partials.admin-accordion-summary', ['accordionTitle' => __('Advanced details', 'daytidy')])
    <div class="wui-stack {{ \DayTidy\Html::get_daytidy_class('accordion-body') }}">
        @if($kind === 'a2a')
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('A2A discovery uses a public Agent Card. Share the generated card URL with the assistant provider. A well-known link is available on eligible dedicated domains.', 'daytidy') }}</p>
        @else
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Share the public catalog and Guest Booking API reference with your assistant provider.', 'daytidy') }}</p>
        @endif
        @if($kind === 'a2a' && $health)
            @foreach($health as $check)
                <div class="wui-stack">
                    <div class="wui-inline">
                        <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ $urlLabels[$check['check']] }}</strong>
                        {!! \Webilia\UI\Badge::render([
                            'label' => $check['passed'] ? __('Verified', 'daytidy') : __('Check failed', 'daytidy'),
                            'tone' => $check['passed'] ? 'success' : 'danger',
                        ]) !!}
                    </div>
                    {!! \DayTidy\Form::copyableCode(['value' => $check['url']]) !!}
                </div>
            @endforeach
        @else
            @foreach($connection['urls'] as $key => $endpoint)
                <div class="wui-stack">
                    <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ $urlLabels[$key] }}</strong>
                    {!! \DayTidy\Form::copyableCode(['value' => $endpoint]) !!}
                </div>
            @endforeach
        @endif
        <a href="{!! esc_url('https://docs.webilia.com/daytidy/ai-connections/developer-setup/#' . $section['guide_anchor']) !!}">{{ $section['guide'] }}</a>
    </div>
</details>
