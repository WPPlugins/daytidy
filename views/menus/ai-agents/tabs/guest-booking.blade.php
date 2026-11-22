<div class="daytidy-row daytidy-gap-20px">
    <div class="daytidy-col-6 wui-stack">
        @include('menus.ai-agents.connection', ['kind' => 'public', 'section' => $sections['public'], 'connection' => $data['public']])
    </div>
    <div class="daytidy-col-6 wui-stack">
        @include('menus.ai-agents.connection', ['kind' => 'a2a', 'section' => $sections['a2a'], 'connection' => $data['a2a']])
    </div>
</div>

<section class="wui-card wui-stack">
    <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Public AI Guest Booking', 'daytidy') }}</h2>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Compatible assistants can make guest bookings through your public API. Public requests can attract spam or false reservations. Daytidy requires an email code by default.', 'daytidy') }}</p>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __("When customer registration is enabled, AI guest bookings verify the customer's email and automatically create an account if needed. This applies even when manual registration is selected for website bookings.", 'daytidy') }}</p>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">
        @if($data['guest']['enabled'] && $data['guest']['ready'])
            {{ __('Public guest booking is active.', 'daytidy') }}
            <a href="{!! esc_url(\DayTidy\AgentAccess\Site::endpoint('guest/openapi')) !!}">{{ __('Guest booking API', 'daytidy') }}</a>
        @elseif($data['guest']['ready'])
            {{ __('Guest booking is off.', 'daytidy') }}
        @else
            {{ __('Public booking access over HTTPS and the booking module are required.', 'daytidy') }}
        @endif
    </p>
    @if($data['guest']['enabled'] || $data['guest']['ready'])
        @include('menus.ai-agents.action', [
            'action' => $data['guest']['enabled'] ? 'guest-disable' : 'guest-enable',
            'label' => $data['guest']['enabled'] ? __('Disable public AI guest bookings', 'daytidy') : __('Enable public AI guest bookings', 'daytidy'),
            'danger' => $data['guest']['enabled'],
        ])
    @endif
    <form method="post" action="{!! esc_url($formUrl) !!}" class="wui-stack" data-daytidy-ai-connection-form>
        <input type="hidden" name="agent_action" value="guest-verification">
        <input type="hidden" name="_wpnonce" value="{{ wp_create_nonce(\DayTidy\AgentAccess\Settings::nonce('guest-verification')) }}">
        <input type="hidden" name="offerings" value="">
        @php $verificationHelp = __('Select published offerings by name. With customer registration off, the exception applies to eligible single-seat free bookings with at least three available seats. Leave the selection empty to require email verification for all offerings.', 'daytidy'); @endphp
        {!! \DayTidy\Form::autosuggest([
            'source' => \DayTidy\Helpers\Autosuggest::GUEST_OFFERINGS,
            'name' => 'offerings',
            'id' => 'daytidy-guest-verification-offerings',
            'class' => 'hide-if-no-js',
            'label' => __('Offerings that can skip email verification', 'daytidy'),
            'placeholder' => __('Search published offerings', 'daytidy'),
            'description' => $verificationHelp,
            'values' => $data['guest']['unverified'],
            'input_attributes' => ['maxlength' => 200],
        ]) !!}
        <noscript>
            <label class="wui-stack">
                <span class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ __('Offerings that can skip email verification', 'daytidy') }}</span>
                <input class="wui-input" name="offerings" value="{{ implode(', ', $data['guest']['unverified']) }}" maxlength="2000"
                    aria-describedby="daytidy-guest-verification-help">
            </label>
            <p id="daytidy-guest-verification-help" class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ $verificationHelp }}</p>
            <p>{{ __('Enter published offering IDs separated by commas, or enable JavaScript to search by name.', 'daytidy') }}</p>
        </noscript>
        <div class="wui-inline">
            <button class="wui-button wui-button--secondary" type="submit">{{ __('Save verification settings', 'daytidy') }}</button>
        </div>
    </form>
</section>

<section class="wui-card wui-stack">
    <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Public AI Guest Cancellation', 'daytidy') }}</h2>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('Customers can ask a compatible assistant to cancel an existing AI guest booking. They must give the assistant a fresh code sent to the email on the booking and explicitly approve the cancellation.', 'daytidy') }}</p>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ __('This setting works independently of new guest bookings. Customer Portal cancellation rules apply.', 'daytidy') }}</p>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">
        @if($data['guest_cancellation']['enabled'] && $data['guest_cancellation']['ready'])
            {{ __('Active.', 'daytidy') }}
            <a href="{!! esc_url(\DayTidy\AgentAccess\Site::endpoint('guest/openapi')) !!}">{{ __('Guest cancellation API', 'daytidy') }}</a>
        @elseif($data['guest_cancellation']['ready'])
            {{ __('Guest cancellation is off.', 'daytidy') }}
        @else
            {{ __('Public Agent Access over HTTPS, the booking module, and Customer Portal cancellation are required.', 'daytidy') }}
        @endif
    </p>
    @if($data['guest_cancellation']['enabled'] || $data['guest_cancellation']['ready'])
        @include('menus.ai-agents.action', [
            'action' => $data['guest_cancellation']['enabled'] ? 'guest-cancellation-disable' : 'guest-cancellation-enable',
            'label' => $data['guest_cancellation']['enabled'] ? __('Disable public AI guest cancellation', 'daytidy') : __('Enable public AI guest cancellation', 'daytidy'),
            'danger' => $data['guest_cancellation']['enabled'],
        ])
    @endif
</section>

<section class="wui-card wui-stack">
    <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ __('Stripe payments for AI guest bookings', 'daytidy') }}</h2>
    @php
        $stripe = $data['guest']['stripe'];
        $stripeHelp = [
            'stripe_guest_booking_required' => __('Enable public AI guest bookings first.', 'daytidy'),
            'stripe_pro_required' => __('Install DayTidy Pro to set up Stripe payments for guest agents.', 'daytidy'),
            'stripe_gateway_unavailable' => __('Enable the Pro Online Payments module and configure the Stripe gateway.', 'daytidy'),
            'stripe_merchant_required' => __('Add the Stripe account ID to DAYTIDY_AGENT_STRIPE for this site.', 'daytidy'),
            'stripe_environment_mismatch' => __('Set test or live mode to match your Stripe gateway keys.', 'daytidy'),
            'stripe_seller_profile_required' => __('Configure the Stripe Business Network profile for this account and environment.', 'daytidy'),
            'stripe_issuer_required' => __('Configure the verified quote-aware Stripe issuer profiles.', 'daytidy'),
            'stripe_webhook_required' => __('Configure the Stripe signing secret for this endpoint.', 'daytidy'),
            'stripe_configuration_changed' => __('Verify and activate the updated Stripe configuration.', 'daytidy'),
        ];
    @endphp
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ $stripe['active'] ? __('Stripe is available to compatible agents for USD bookings.', 'daytidy')
        : ($stripeHelp[$stripe['reason']] ?? __('Stripe payments for guest agents are off.', 'daytidy')) }}</p>
    @if($stripe['webhook'] && $data['guest']['ready'])
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ $stripe['environment'] === 'live' ? __('Live mode', 'daytidy') : __('Test mode', 'daytidy') }}</p>
        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <span class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ __('Stripe webhook endpoint', 'daytidy') }}</span>
            <input class="wui-input" type="url" readonly value="{{ $stripe['webhook'] }}">
        </label>
    @endif
    @if($stripe['enabled'])
        @include('menus.ai-agents.action', [
            'action' => 'guest-stripe-disable',
            'label' => __('Disable Stripe for guest agents', 'daytidy'),
            'danger' => true,
        ])
    @endif
    @if(!$stripe['active'] && in_array($stripe['reason'], ['', 'stripe_configuration_changed'], true))
        @include('menus.ai-agents.action', [
            'action' => 'guest-stripe-enable',
            'label' => __('Verify and enable Stripe for guest agents', 'daytidy'),
            'danger' => false,
        ])
    @endif
</section>
