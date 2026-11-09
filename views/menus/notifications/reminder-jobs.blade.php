<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-notification-table-panel daytidy-notification-table-panel--reminders">
    <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-font-bold">{{ esc_html__('Reminder Jobs', 'daytidy') }}</h2>
    <form method="get" class="daytidy-notification-table-form">
        <input type="hidden" name="page" value="{!! esc_attr(\DayTidy\Menu\Menus\Notifications::PAGE) !!}">
        <input type="hidden" name="tab" value="{!! esc_attr(\DayTidy\Menu\Menus\Notifications::TAB_REMINDER_JOBS) !!}">
        <div class="daytidy-notification-table-scroll">
            {!! $table->display() !!}
            @include('menus.notifications.table-results-summary', ['table' => $table])
        </div>
    </form>
</div>
