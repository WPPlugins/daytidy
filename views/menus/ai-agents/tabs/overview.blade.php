<section class="wui-card wui-stack daytidy-stack-lg">
    <div class="wui-stack">
        <div class="wui-inline">
            <span class="wui daytidy-icon-scope"><span class="wui-icon wui-icon--plug" aria-hidden="true"></span></span>
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Connect AI assistants to your business', 'daytidy') }}</h2>
        </div>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Let customers find your services, check availability, and request a booking from an assistant they already use. With DayTidy Pro, you can also let an assistant help with your schedule and reports.', 'daytidy') }}</p>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('The conversation happens in the external assistant. DayTidy verifies the customer’s email when required before it books or cancels.', 'daytidy') }}</p>
    </div>
    <div class="daytidy-cluster">
        <a class="wui-button wui-button--primary" href="{!! esc_url($tabUrls['guest-booking']) !!}">{{ __('Set up guest booking', 'daytidy') }}</a>
        <a class="wui-button wui-button--secondary" href="{!! esc_url($tabUrls['owner-access']) !!}">{{ __('Explore owner access', 'daytidy') }}</a>
    </div>
</section>

<div class="daytidy-row daytidy-gap-20px">
    <section class="daytidy-col-7 wui-card wui-stack">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Get started', 'daytidy') }}</h2>
        <ol class="wui-stack">
            <li class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">
                <strong class="daytidy-font-semibold daytidy-text-neutral-900">{{ __('Choose who the assistant will help.', 'daytidy') }}</strong>
                {{ __('Use Guest Booking to help customers find and book services. Use Owner Access for your own schedule or reports.', 'daytidy') }}
            </li>
            <li class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">
                <strong class="daytidy-font-semibold daytidy-text-neutral-900">{{ __('Share your discovery link.', 'daytidy') }}</strong>
                {{ __('Enable A2A to publish an Agent Card for compatible assistants, or share the REST catalog URL.', 'daytidy') }}
            </li>
        </ol>
        <a href="https://docs.webilia.com/daytidy/ai-connections/">{{ __('Read the AI Agents guide', 'daytidy') }}</a>
    </section>

    <section class="daytidy-col-5 wui-card wui-stack">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Site status', 'daytidy') }}</h2>
        <div class="wui-panel wui-stack">
            <div class="wui-inline">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ __('Public booking access', 'daytidy') }}</h3>
                {!! \Webilia\UI\Badge::render(['label' => $statuses[$data['public']['state']],
                    'tone' => $data['public']['state'] === 'available' ? 'success' : 'neutral']) !!}
            </div>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Published offerings, availability, and pricing are visible to compatible assistants.', 'daytidy') }}</p>
        </div>
        <div class="wui-panel wui-stack">
            <div class="wui-inline">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ __('Owner access', 'daytidy') }}</h3>
                {!! \Webilia\UI\Badge::render(['label' => $data['pro'] ? __('Pro active', 'daytidy') : __('Requires Pro', 'daytidy'), 'tone' => 'neutral']) !!}
            </div>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('A compatible WordPress connector can use the permissions of a team member’s WordPress account.', 'daytidy') }}</p>
        </div>
        <a href="{!! esc_url($tabUrls['security-activity']) !!}">{{ __('See how to turn off access', 'daytidy') }}</a>
    </section>
</div>
