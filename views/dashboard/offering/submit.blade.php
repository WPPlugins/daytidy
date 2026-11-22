<?php defined('ABSPATH') || exit; ?>

<div
    class="daytidy-dashboard-submit"
    data-daytidy-dashboard-editor-nonce="{{ esc_attr(wp_create_nonce('daytidy-dashboard-offering-editor')) }}"
>
    <input type="hidden" name="daytidy[id]" value="{!! esc_attr($post->ID) !!}" id="daytidy-dashboard-id">
    <input type="hidden" name="daytidy[daytidy_configuration_revision]" value="{{ esc_attr($configuration_revision) }}">
    <input type="hidden" name="action" value="daytidy-dashboard-offering-save">
    {!! \DayTidy\Forms\Fields\Nonce::html([
        'action' => 'daytidy-dashboard-offering-save',
    ]) !!}
    <h2 class="daytidy-fe-heading-3">{{ esc_html__('Save offering', 'daytidy-pro') }}</h2>
    @php(do_action('DayTidy/A__views/dashboard/editor__before_submit_button', $post))
    <button type="submit" class="wui-button">
        {{ esc_html__('Save', 'daytidy') }}
    </button>
    @php(do_action('DayTidy/A__views/dashboard/editor__after_submit_button', $post))
</div>
