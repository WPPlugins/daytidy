<form method="post" action="{!! esc_url($formUrl) !!}" class="wui-stack {{ $action === 'rotate' ? 'daytidy-gap-16px' : '' }}" data-daytidy-ai-connection-form>
    <input type="hidden" name="agent_action" value="{{ $action }}">
    <input type="hidden" name="_wpnonce" value="{{ wp_create_nonce(\DayTidy\AgentAccess\Settings::nonce($action)) }}">
    @if($action === 'rotate')
        <label class="wui-choice daytidy-gap-8px">
            <input class="daytidy-checkbox" type="checkbox" name="confirm_rotation" value="yes" required>
            <span>{{ __('I understand that current guest links will expire and the discovery link will turn off.', 'daytidy') }}</span>
        </label>
    @endif
    <div class="wui-inline">
        <button class="wui-button {{ $danger ? 'wui-button--danger' : (($primary ?? false) ? 'wui-button--primary' : 'wui-button--secondary') }}"
            type="submit" @if(!empty($hint)) title="{{ $hint }}" @endif>{{ $label }}</button>
    </div>
</form>
