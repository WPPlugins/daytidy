<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-notification-table-panel daytidy-notification-table-panel--delivery">
    <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-font-bold">{{ esc_html__('Delivery Logs', 'daytidy') }}</h2>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }} daytidy-text-neutral-600">{{ esc_html__('Track WordPress or the active mail transport send attempts. Final inbox delivery, bounce-spam placement, opens, and clicks are not tracked by DayTidy.', 'daytidy') }}</p>

    <form method="get" class="daytidy-notification-table-form">
        <input type="hidden" name="page" value="{!! esc_attr(\DayTidy\Menu\Menus\Notifications::PAGE) !!}">
        {!! wp_nonce_field(\DayTidy\Menu\Menus\Notifications::BULK_NONCE_ACTION, \DayTidy\Menu\Menus\Notifications::BULK_NONCE_FIELD, false, false) !!}
        <div class="daytidy-notification-table-scroll">
            {!! $table->display() !!}
            @include('menus.notifications.table-results-summary', ['table' => $table])
        </div>
    </form>
</div>
