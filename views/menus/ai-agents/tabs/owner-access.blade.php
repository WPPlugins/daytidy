<section class="wui-card wui-stack">
    <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Connect an owner assistant', 'daytidy') }}</h2>
    @if(!$data['pro'])
        <p>{{ __('Owner abilities require an active DayTidy Pro entitlement.', 'daytidy') }}</p>
    @elseif(!$data['abilities_supported'])
        <p>{{ __('Update to WordPress 6.9 or later to use DayTidy owner abilities.', 'daytidy') }}</p>
    @else
        <p>{{ __('DayTidy provides WordPress Abilities for your schedule, reports, offerings and resources.', 'daytidy') }}</p>
        <ol class="wui-stack">
            <li>{{ __('Choose a compatible WordPress MCP provider such as Easy MCP AI or the official WordPress MCP Adapter.', 'daytidy') }}</li>
            <li>{{ __('Connect the provider using a WordPress account with the DayTidy permissions needed for the work.', 'daytidy') }}</li>
            <li>{{ __('In your provider, enable the DayTidy abilities you want to use and follow its instructions to connect your assistant.', 'daytidy') }}</li>
        </ol>
        <p>{{ __('Enabling an ability lets the assistant find it. WordPress permissions determine who can use it and which records they can access.', 'daytidy') }}</p>
    @endif
</section>
