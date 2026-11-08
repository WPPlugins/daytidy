<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-notification-overview daytidy-notification-panel">
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }} daytidy-text-neutral-600">{{ esc_html__('Monitor notification send attempts, failed deliveries, and scheduled reminder jobs.', 'daytidy') }}</p>

    <div class="daytidy-notification-overview-grid">
        <section class="daytidy-notification-overview-card">
            <div class="wui-section__header"><h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Sent Attempts', 'daytidy') }}</h3></div>
            <div class="daytidy-notification-overview-card-body">
                <span class="{{ \DayTidy\Html::get_daytidy_class('title--xl') }} daytidy-leading-28 daytidy-notification-overview-value">{{ esc_html((string) ($log_counts[\DayTidy\Modules\Notifications\DeliveryLog::STATUS_SENT] ?? 0)) }}</span>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600 daytidy-notification-overview-description">{{ esc_html__('Accepted by WordPress or the active mail transport.', 'daytidy') }}</p>
            </div>
        </section>
        <section class="daytidy-notification-overview-card">
            <div class="wui-section__header"><h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Failed Attempts', 'daytidy') }}</h3></div>
            <div class="daytidy-notification-overview-card-body">
                <span class="{{ \DayTidy\Html::get_daytidy_class('title--xl') }} daytidy-leading-28 daytidy-notification-overview-value">{{ esc_html((string) ($log_counts[\DayTidy\Modules\Notifications\DeliveryLog::STATUS_FAILED] ?? 0)) }}</span>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600 daytidy-notification-overview-description">{{ esc_html__('Rejected by WordPress, SMTP, or the active mail transport.', 'daytidy') }}</p>
            </div>
        </section>
        <section class="daytidy-notification-overview-card">
            <div class="wui-section__header"><h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Skipped Attempts', 'daytidy') }}</h3></div>
            <div class="daytidy-notification-overview-card-body">
                <span class="{{ \DayTidy\Html::get_daytidy_class('title--xl') }} daytidy-leading-28 daytidy-notification-overview-value">{{ esc_html((string) ($log_counts[\DayTidy\Modules\Notifications\DeliveryLog::STATUS_SKIPPED] ?? 0)) }}</span>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600 daytidy-notification-overview-description">{{ esc_html__('Not attempted because the notification was not eligible.', 'daytidy') }}</p>
            </div>
        </section>
        <section class="daytidy-notification-overview-card">
            <div class="wui-section__header"><h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Pending Reminders', 'daytidy') }}</h3></div>
            <div class="daytidy-notification-overview-card-body">
                <span class="{{ \DayTidy\Html::get_daytidy_class('title--xl') }} daytidy-leading-28 daytidy-notification-overview-value">{{ esc_html((string) ($job_counts[\DayTidy\Modules\Notifications\ReminderJob::STATUS_PENDING] ?? 0)) }}</span>
            </div>
        </section>
        <section class="daytidy-notification-overview-card">
            <div class="wui-section__header"><h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Failed Reminders', 'daytidy') }}</h3></div>
            <div class="daytidy-notification-overview-card-body">
                <span class="{{ \DayTidy\Html::get_daytidy_class('title--xl') }} daytidy-leading-28 daytidy-notification-overview-value">{{ esc_html((string) ($job_counts[\DayTidy\Modules\Notifications\ReminderJob::STATUS_FAILED] ?? 0)) }}</span>
            </div>
        </section>
    </div>
</div>

@if ($table)
    @include('menus.notifications.delivery-logs', ['table' => $table])
@endif
