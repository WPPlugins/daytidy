<?php
namespace DayTidy\Menu\Menus;

use Webilia\UI\Notice;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;
use DayTidy\Menu\Tables\NotificationDeliveryLogs;
use DayTidy\Menu\Tables\NotificationReminderJobs;
use DayTidy\Modules\Notifications\DeliveryLogRepository;
use DayTidy\Modules\Notifications\ReminderJobRepository;
use DayTidy\Posts\Notification;
use Webilia\WP\Interfaces\Initiable;

class Notifications extends Base implements Initiable
{
    const PAGE = 'daytidy-notification-center';
    const TAB_OVERVIEW = 'overview';
    const TAB_DELIVERY_LOGS = 'delivery-logs';
    const TAB_REMINDER_JOBS = 'reminder-jobs';
    const BULK_NONCE_ACTION = 'bulk-daytidy-notification-delivery-logs';
    const BULK_NONCE_FIELD = 'daytidy_delivery_log_bulk_nonce';

    public string $tab;

    public function __construct()
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_SETTINGS,
            'slug' => self::PAGE,
            'callback' => [$this, 'output'],
            'position' => 6.5,
        ]);

        $this->tab = $this->currentTab();
    }

    public function label(): string
    {
        return esc_html__('Notifications', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Notifications', 'daytidy');
    }

    public function init(): void
    {
        add_action('load-daytidy_page_' . self::PAGE, [$this, 'load']);
        add_filter('set-screen-option', [$this, 'setScreenOption'], 10, 3);
        add_filter('DayTidy/F__DayTidy/Menu/Header__post_type_submenus/submenus', [$this, 'postTypeSubmenus'], 10, 2);
    }

    public function output(): void
    {
        $header_submenus = $this->headerSubmenus($this->tab);
        $message = $this->message();

        if ($this->tab === self::TAB_REMINDER_JOBS)
        {
            if (!$this->operationsEnabled()) wp_die(esc_html__('Notification operations require DayTidy Pro.', 'daytidy'), '', ['response' => 403]);

            $table = new NotificationReminderJobs(new ReminderJobRepository(), $this->jobFilters());
            $table->prepare_items();
            $content = $this->view()->render('menus.notifications.reminder-jobs', compact('table'));
        }
        else
        {
            $operations_enabled = $this->operationsEnabled();
            $log_counts = $operations_enabled ? (new DeliveryLogRepository())->statusCounts() : [];
            $job_counts = $operations_enabled ? (new ReminderJobRepository())->statusCounts() : [];
            $table = null;

            if ($operations_enabled)
            {
                $table = new NotificationDeliveryLogs(new DeliveryLogRepository(), $this->logFilters());
                $table->prepare_items();
            }

            $content = $this->view()->render('menus.notifications.overview', compact('log_counts', 'job_counts', 'table'));
        }

        $this->print('menus.notifications.tpl', compact('header_submenus', 'content', 'message'));
    }

    public function load(): void
    {
        if ($this->operationsEnabled() && $this->tab === self::TAB_OVERVIEW)
        {
            $this->processBulkAction();

            add_screen_option('per_page', [
                'default' => 20,
                'label' => esc_html__('Delivery logs', 'daytidy'),
                'option' => 'daytidy_notification_logs_per_page',
            ]);
        }

        if ($this->operationsEnabled() && $this->tab === self::TAB_REMINDER_JOBS)
        {
            add_screen_option('per_page', [
                'default' => 20,
                'label' => esc_html__('Reminder jobs', 'daytidy'),
                'option' => 'daytidy_notification_reminder_jobs_per_page',
            ]);
        }
    }

    private function processBulkAction(): void
    {
        if (isset($_GET['filter_action'])) return;

        $action = $this->queryValue('action', true);
        if ($action === '' || $action === '-1') $action = $this->queryValue('action2', true);
        if ($action !== 'delete') return;

        if (!current_user_can(Capabilities::MANAGE_SETTINGS)) wp_die(esc_html__('You are not allowed to delete notification delivery logs.', 'daytidy'), '', ['response' => 403]);
        check_admin_referer(self::BULK_NONCE_ACTION, self::BULK_NONCE_FIELD);

        $selected = isset($_GET['delivery_log']) && is_array($_GET['delivery_log'])
            ? wp_unslash($_GET['delivery_log'])
            : [];
        $ids = [];
        foreach ($selected as $id)
        {
            if (is_scalar($id) && absint($id) > 0) $ids[] = absint($id);
        }

        $ids = array_unique($ids);
        $repository = new DeliveryLogRepository();
        $deleted = 0;
        foreach ($ids as $id)
        {
            if ($repository->delete($id)) $deleted++;
        }

        $redirect = array_merge($this->logFilters(), [
            'page' => self::PAGE,
            'paged' => max(1, absint($this->queryValue('paged'))),
            'orderby' => $this->queryValue('orderby', true),
            'order' => $this->queryValue('order', true),
            'daytidy_notice' => !$ids ? 'logs-not-selected' : ($deleted ? 'logs-deleted' : 'logs-delete-failed'),
            'daytidy_deleted' => $deleted,
        ]);

        wp_safe_redirect(add_query_arg($redirect, admin_url('admin.php')));
        exit;
    }

    /**
     * @param mixed $status
     * @param mixed $value
     * @return mixed
     */
    public function setScreenOption($status, string $option, $value)
    {
        if (!in_array($option, ['daytidy_notification_logs_per_page', 'daytidy_notification_reminder_jobs_per_page'], true)) return $status;

        return max(1, min(200, absint($value)));
    }

    /**
     * @param mixed[] $submenus
     * @param object $screen
     * @return mixed[]
     */
    public function postTypeSubmenus(array $submenus, $screen): array
    {
        if ((string) ($screen->post_type ?? '') !== Notification::PT) return $submenus;

        return $this->headerSubmenus('templates');
    }

    /**
     * @return mixed[]
     */
    public function headerSubmenus(string $selected): array
    {
        $submenus = [
            [
                'title' => esc_html__('Overview', 'daytidy'),
                'url' => admin_url('admin.php?page=' . self::PAGE),
                'selected' => $selected === self::TAB_OVERVIEW,
                'icon' => 'wui-icon daytidy-admin-icon wui-icon--layout',
            ],
            [
                'title' => esc_html__('Templates', 'daytidy'),
                'url' => admin_url('edit.php?post_type=' . Notification::PT),
                'selected' => $selected === 'templates',
                'icon' => 'wui-icon daytidy-admin-icon wui-icon--second-bracket-square',
            ],
        ];

        if ($this->operationsEnabled())
        {
            $submenus[] = [
                'title' => esc_html__('Reminder Jobs', 'daytidy'),
                'url' => add_query_arg('tab', self::TAB_REMINDER_JOBS, admin_url('admin.php?page=' . self::PAGE)),
                'selected' => $selected === self::TAB_REMINDER_JOBS,
                'icon' => 'wui-icon daytidy-admin-icon wui-icon--time-half-pass',
            ];
        }

        return $submenus;
    }

    private function currentTab(): string
    {
        $tab = $this->queryValue('tab', true) ?: self::TAB_OVERVIEW;

        if ($tab === self::TAB_DELIVERY_LOGS) return self::TAB_OVERVIEW;

        $allowed = [self::TAB_OVERVIEW, self::TAB_REMINDER_JOBS];

        return in_array($tab, $allowed, true)
            ? $tab
            : self::TAB_OVERVIEW;
    }

    /**
     * @return mixed[]
     */
    private function logFilters(): array
    {
        return [
            'status' => $this->queryValue('status', true),
            'source' => $this->queryValue('source', true),
            'booking_ref' => $this->queryValue('booking_ref'),
            'recipient' => $this->queryValue('recipient'),
        ];
    }

    /**
     * @return mixed[]
     */
    private function jobFilters(): array
    {
        return [
            'status' => $this->queryValue('status', true),
            'booking_ref' => $this->queryValue('booking_ref'),
        ];
    }

    private function queryValue(string $key, bool $slug = false): string
    {
        if (!isset($_GET[$key]) || !is_scalar($_GET[$key])) return '';

        $value = wp_unslash((string) $_GET[$key]);
        return $slug ? sanitize_key($value) : sanitize_text_field($value);
    }

    private function message(): string
    {
        $notice = $this->queryValue('daytidy_notice', true);
        if ($notice === 'retry-sent') return Notice::render(['tone' => 'success', 'message' => __('Notification retry sent.', 'daytidy')]);
        if ($notice === 'retry-failed') return Notice::render(['tone' => 'danger', 'message' => __('Notification retry failed.', 'daytidy')]);
        if ($notice === 'reminder-ran') return Notice::render(['tone' => 'success', 'message' => __('Reminder job processed.', 'daytidy')]);
        if ($notice === 'logs-deleted')
        {
            $deleted = absint($this->queryValue('daytidy_deleted'));

            return Notice::render([
                'tone' => 'success',
                // translators: %d: Number of deleted delivery logs.
                'message' => sprintf(_n('%d delivery log deleted.', '%d delivery logs deleted.', $deleted, 'daytidy'), $deleted),
            ]);
        }

        if ($notice === 'logs-not-selected') return Notice::render(['tone' => 'warning', 'message' => __('Select at least one delivery log to delete.', 'daytidy')]);
        if ($notice === 'logs-delete-failed') return Notice::render(['tone' => 'danger', 'message' => __('No delivery logs could be deleted.', 'daytidy')]);

        return '';
    }

    private function operationsEnabled(): bool
    {
        return (bool) apply_filters('DayTidy/F__DayTidy/Menu/Menus/Notifications__operations/enabled', false, $this);
    }
}
