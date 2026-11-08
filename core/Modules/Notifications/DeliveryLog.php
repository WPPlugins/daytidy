<?php
namespace DayTidy\Modules\Notifications;

class DeliveryLog
{
    const STATUS_SENT = 'sent';
    const STATUS_FAILED = 'failed';
    const STATUS_SKIPPED = 'skipped';

    const SOURCE_EVENT = 'event';
    const SOURCE_TEST = 'test';
    const SOURCE_RETRY = 'retry';
    const SOURCE_REMINDER = 'reminder';

    /**
     * @return string[]
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_SENT,
            self::STATUS_FAILED,
            self::STATUS_SKIPPED,
        ];
    }

    /**
     * @return string[]
     */
    public static function sources(): array
    {
        return [
            self::SOURCE_EVENT,
            self::SOURCE_TEST,
            self::SOURCE_RETRY,
            self::SOURCE_REMINDER,
        ];
    }

    public static function statusLabel(string $status): string
    {
        if ($status === self::STATUS_SENT) return esc_html__('Sent', 'daytidy');
        if ($status === self::STATUS_FAILED) return esc_html__('Failed', 'daytidy');
        if ($status === self::STATUS_SKIPPED) return esc_html__('Skipped', 'daytidy');

        return $status;
    }

    public static function sourceLabel(string $source): string
    {
        if ($source === self::SOURCE_EVENT) return esc_html__('Event', 'daytidy');
        if ($source === self::SOURCE_TEST) return esc_html__('Test', 'daytidy');
        if ($source === self::SOURCE_RETRY) return esc_html__('Retry', 'daytidy');
        if ($source === self::SOURCE_REMINDER) return esc_html__('Reminder', 'daytidy');

        return $source;
    }
}
