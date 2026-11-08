<?php
namespace DayTidy\Entities;

use DayTidy\Modules\Notifications\Registry;
use Webilia\WP\Entities\Post;

class Notification extends Post
{
    public function trigger(): string
    {
        return (string) $this->meta_get('daytidy_notification_trigger', Registry::TRIGGER_BOOKING_CREATED);
    }

    public function type(): string
    {
        return (string) $this->meta_get('daytidy_notification_type', Registry::TYPE_EMAIL);
    }

    public function enabled(): bool
    {
        return (bool) $this->meta_get('daytidy_notification_enabled', 1);
    }

    /**
     * @return array{value: int, unit: string}
     */
    public function reminderSchedule(): array
    {
        $schedule = $this->meta_get('daytidy_notification_reminder_schedule', []);
        $schedule = is_array($schedule) ? $schedule : [];

        $value = max(1, absint($schedule['value'] ?? 24));
        $unit = sanitize_key((string) ($schedule['unit'] ?? 'hours'));
        if (!in_array($unit, ['minutes', 'hours', 'days'], true)) $unit = 'hours';

        return [
            'value' => $value,
            'unit' => $unit,
        ];
    }

    /**
     * @return mixed[]
     */
    public function templates(): array
    {
        $templates = $this->meta_get('daytidy_notification_templates', []);

        return is_array($templates) ? $templates : [];
    }

    /**
     * @return mixed[]
     */
    public function template(string $context): array
    {
        $templates = $this->templates();
        $template = $templates[$context] ?? [];

        return is_array($template) ? $template : [];
    }
}
