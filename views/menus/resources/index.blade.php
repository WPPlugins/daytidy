<?php defined('ABSPATH') || exit; ?>

<hr class="wp-header-end">
<div class="wrap wui daytidy-ui daytidy-wrap daytidy-resources-wrap daytidy-resources-list-wrap">

    <div class="{{ \DayTidy\Html::get_daytidy_class('main') }}">
        @if (!empty($message))
            <div class="daytidy-resources-notice-area">
                {!! $message !!}
            </div>
        @endif

        <form method="get" class="daytidy-resources-list-form daytidy-resources-list-panel">
            <input type="hidden" name="page" value="{!! esc_attr(\DayTidy\Menu\Menus\Resources::PAGE) !!}">
            @if ($status !== 'all')
                <input type="hidden" name="resource_status" value="{!! esc_attr($status) !!}">
            @endif
            <div class="daytidy-list-table-status-search">
                @php($table->views())
                @php($table->search_box(esc_html__('Search Resources', 'daytidy'), 'daytidy-resource'))
            </div>
            {!! wp_nonce_field(\DayTidy\Menu\Menus\Resources::BULK_NONCE_ACTION, \DayTidy\Menu\Menus\Resources::BULK_NONCE_FIELD, false, false) !!}
            @php($table->display())
        </form>
    </div>
</div>
