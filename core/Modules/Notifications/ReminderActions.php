<?php
namespace DayTidy\Modules\Notifications;

use DayTidy\Capabilities;
use DayTidy\Menu\Menus\Notifications as NotificationsMenu;

class ReminderActions
{
    const ACTION_RUN = 'daytidy_notification_run_reminder_job';
    const NONCE_RUN = 'daytidy_notification_run_reminder_job';

    public function init(): void
    {
        add_action('admin_post_' . self::ACTION_RUN, [$this, 'run']);
    }

    public function run(): void
    {
        if (!current_user_can(Capabilities::MANAGE_SETTINGS)) wp_die(esc_html__('You are not allowed to run reminder jobs.', 'daytidy'));

        $job_id = isset($_GET['job_id']) ? absint(wp_unslash($_GET['job_id'])) : 0;
        check_admin_referer(self::NONCE_RUN . '_' . $job_id);

        (new ReminderScheduler())->processJob($job_id);

        $redirect = wp_get_referer() ?: add_query_arg([
            'page' => NotificationsMenu::PAGE,
            'tab' => NotificationsMenu::TAB_REMINDER_JOBS,
        ], admin_url('admin.php'));

        wp_safe_redirect(add_query_arg('daytidy_notice', 'reminder-ran', $redirect));
        exit;
    }
}
