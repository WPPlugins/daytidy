<?php
namespace DayTidy\Modules\Notifications;

use DayTidy\Entities\Notification as NotificationEntity;
use DayTidy\Posts\Notification;

class Seeder
{
    public function init(): void
    {
        add_action('init', [$this, 'run'], 30);
    }

    public function run(): void
    {
        if (!post_type_exists(Notification::PT)) return;

        $operations_enabled = (bool) apply_filters('DayTidy/F__DayTidy/Menu/Menus/Notifications__operations/enabled', false);

        foreach (Registry::triggers() as $trigger => $details)
        {
            $required = $details['required_recipient'] ?? null;
            $existing_id = $this->existingId($trigger, $required !== null);
            if ($existing_id)
            {
                if ($required !== null) $this->restoreRequired($existing_id, $required);
                $this->backfillReminder($trigger, $existing_id, $operations_enabled);
                continue;
            }

            $post_id = wp_insert_post([
                'post_type' => Notification::PT,
                'post_title' => $details['label'],
                'post_status' => 'publish',
            ]);

            if (!$post_id || is_wp_error($post_id)) continue;

            update_post_meta($post_id, 'daytidy_notification_seed_key', $trigger . ':' . Registry::TYPE_EMAIL);
            update_post_meta($post_id, 'daytidy_notification_trigger', $trigger);
            update_post_meta($post_id, 'daytidy_notification_type', Registry::TYPE_EMAIL);
            update_post_meta($post_id, 'daytidy_notification_enabled', 1);
            update_post_meta($post_id, 'daytidy_notification_templates', Defaults::templates($trigger));

            $this->backfillReminder($trigger, absint($post_id), $operations_enabled);
        }
    }

    private function existingId(string $trigger, bool $required): int
    {
        $meta_query = [
            ['key' => 'daytidy_notification_seed_key', 'value' => $trigger . ':' . Registry::TYPE_EMAIL],
        ];
        if ($required)
        {
            // Older releases allowed a seed to be repurposed as a different template.
            $meta_query[] = ['key' => 'daytidy_notification_trigger', 'value' => $trigger];
            $meta_query[] = ['key' => 'daytidy_notification_type', 'value' => Registry::TYPE_EMAIL];
        }

        $posts = get_posts([
            'post_type' => Notification::PT,
            'post_status' => ['any', 'trash'],
            'posts_per_page' => 1,
            'fields' => 'ids',
            'meta_query' => $meta_query,
        ]);

        return absint($posts[0] ?? 0);
    }

    private function restoreRequired(int $post_id, string $recipient): void
    {
        if (!get_post_meta($post_id, 'daytidy_notification_enabled', true))
            update_post_meta($post_id, 'daytidy_notification_enabled', 1);

        $templates = get_post_meta($post_id, 'daytidy_notification_templates', true);
        if (!is_array($templates) || empty($templates[$recipient]['active']))
            update_post_meta($post_id, 'daytidy_notification_templates', (new NotificationEntity($post_id))->templates());

        $status = get_post_status($post_id);
        if ($status === 'trash') wp_untrash_post($post_id);
        else if ($status !== 'publish') wp_update_post(['ID' => $post_id, 'post_status' => 'publish']);
    }

    private function backfillReminder(string $trigger, int $post_id, bool $operations_enabled): void
    {
        if (!$operations_enabled || $trigger !== Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START) return;

        (new ReminderScheduler())->backfillNotification($post_id);
    }
}
