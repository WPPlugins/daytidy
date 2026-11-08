<?php
namespace DayTidy\Modules\Notifications;

class ReminderJob
{
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SENT = 'sent';
    const STATUS_FAILED = 'failed';
    const STATUS_SKIPPED = 'skipped';

    const CRON_HOOK = 'DayTidy/C__NotificationReminderJob';
    const SWEEPER_HOOK = 'DayTidy/C__NotificationReminderSweeper';

    /**
     * @return string[]
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING,
            self::STATUS_SENT,
            self::STATUS_FAILED,
            self::STATUS_SKIPPED,
        ];
    }

    public static function statusLabel(string $status): string
    {
        if ($status === self::STATUS_PENDING) return esc_html__('Pending', 'daytidy');
        if ($status === self::STATUS_PROCESSING) return esc_html__('Processing', 'daytidy');
        if ($status === self::STATUS_SENT) return esc_html__('Sent', 'daytidy');
        if ($status === self::STATUS_FAILED) return esc_html__('Failed', 'daytidy');
        if ($status === self::STATUS_SKIPPED) return esc_html__('Skipped', 'daytidy');

        return $status;
    }
}
