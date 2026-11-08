<?php
namespace DayTidy\Menu\Tables;

use DayTidy\Html;
defined('ABSPATH') || exit;

use DayTidy\Modules\Notifications\ReminderJob;
use DayTidy\Modules\Notifications\ReminderActions;
use DayTidy\Modules\Notifications\ReminderJobRepository;
use Webilia\UI\Badge;
use WP_List_Table;

if (!class_exists('WP_List_Table'))
{
    $list_table_path = defined('ABSPATH')
        ? ABSPATH . 'wp-admin/includes/class-wp-list-table.php'
        : dirname(__DIR__, 6) . '/wp-admin/includes/class-wp-list-table.php';

    if (is_file($list_table_path)) require_once $list_table_path;
}

class NotificationReminderJobs extends WP_List_Table
{
    private ReminderJobRepository $repository;

    /**
     * @var mixed[]
     */
    private array $filters;

    /**
     * @param mixed[] $filters
     */
    public function __construct(ReminderJobRepository $repository, array $filters = [])
    {
        parent::__construct([
            'singular' => 'notification_reminder_job',
            'plural' => 'notification_reminder_jobs',
            'ajax' => false,
        ]);

        $this->repository = $repository;
        $this->filters = $filters;
    }

    public function prepare_items(): void
    {
        $per_page = $this->get_items_per_page('daytidy_notification_reminder_jobs_per_page', 20);
        $current_page = $this->get_pagenum();
        $args = array_merge($this->filters, [
            'limit' => $per_page,
            'offset' => ($current_page - 1) * $per_page,
            'orderby' => isset($_GET['orderby']) ? sanitize_key(wp_unslash($_GET['orderby'])) : 'due_at',
            'order' => isset($_GET['order']) ? sanitize_key(wp_unslash($_GET['order'])) : 'asc',
        ]);

        $this->items = $this->repository->query($args);
        $total_items = $this->repository->count($this->filters);
        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns(), 'due_at'];

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => (int) ceil($total_items / $per_page),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function get_columns(): array
    {
        return [
            'due_at' => esc_html__('Due', 'daytidy'),
            'status' => esc_html__('Status', 'daytidy'),
            'booking' => esc_html__('Booking', 'daytidy'),
            'notification' => esc_html__('Template', 'daytidy'),
            'context' => esc_html__('Recipient', 'daytidy'),
            'attempts' => esc_html__('Attempts', 'daytidy'),
            'error' => esc_html__('Last Error', 'daytidy'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function get_sortable_columns(): array
    {
        return [
            'due_at' => ['due_at', true],
            'status' => ['status', false],
            'booking' => ['booking_id', false],
            'notification' => ['notification_id', false],
            'attempts' => ['attempts', false],
        ];
    }

    public function no_items(): void
    {
        esc_html_e('No reminder jobs found.', 'daytidy');
    }

    protected function extra_tablenav($which): void
    {
        if ($which !== 'top') return;

        echo '<div class="alignleft actions daytidy-list-filter-controls daytidy-notification-table-filters daytidy-notification-table-filters--reminders">';
        echo '<label class="' . Html::get_daytidy_class('fields-label', 'admin') . ' screen-reader-text" for="daytidy-reminder-filter-booking">' . esc_html__('Booking Ref', 'daytidy') . '</label>';
        printf(
            '<input id="daytidy-reminder-filter-booking" type="text" class="wui-input daytidy-input daytidy-list-filter-control ' . Html::get_daytidy_class('fields', 'admin') . ' daytidy-notification-booking-filter" name="booking_ref" value="%1$s" placeholder="%2$s">',
            esc_attr((string) ($this->filters['booking_ref'] ?? '')),
            esc_attr__('Booking Ref', 'daytidy')
        );
        $selected = (string) ($this->filters['status'] ?? '');
        echo '<label class="' . Html::get_daytidy_class('fields-label', 'admin') . ' screen-reader-text" for="daytidy-reminder-filter-status">' . esc_html__('Status', 'daytidy') . '</label>';
        echo '<select id="daytidy-reminder-filter-status" class="wui-select daytidy-select daytidy-list-filter-control ' . Html::get_daytidy_class('fields', 'admin') . ' daytidy-notification-select-filter" name="status"><option value="">' . esc_html__('All Statuses', 'daytidy') . '</option>';
        foreach (ReminderJob::statuses() as $status)
        {
            printf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr($status),
                selected($selected, $status, false),
                esc_html(ReminderJob::statusLabel($status))
            );
        }

        echo '</select>';
        echo '<button type="submit" class="wui-button wui-button--secondary daytidy-button daytidy-button--secondary" name="filter_action" id="post-query-submit" value="1">' . esc_html__('Filter', 'daytidy') . '</button>';
        echo '</div>';
    }

    /**
     * @param object $item
     */
    public function column_default($item, $column_name): string
    {
        if ($column_name === 'due_at') return esc_html(get_date_from_gmt((string) ($item->due_at ?? ''), 'Y-m-d H:i:s'));
        if ($column_name === 'status') return $this->badge(ReminderJob::statusLabel((string) ($item->status ?? '')), 'status-' . (string) ($item->status ?? ''));
        if ($column_name === 'booking') return $this->postLink(absint($item->booking_id ?? 0), esc_html__('Booking', 'daytidy'));
        if ($column_name === 'notification') return $this->postLink(absint($item->notification_id ?? 0), esc_html__('Template', 'daytidy'));
        if ($column_name === 'context') return $this->badge((string) ($item->recipient_context ?? ''), 'neutral');
        if ($column_name === 'attempts') return esc_html((string) absint($item->attempts ?? 0));
        if ($column_name === 'error') return esc_html((string) ($item->last_error ?? ''));

        return '';
    }

    /**
     * @param object $item
     */
    public function column_status($item): string
    {
        $status = (string) ($item->status ?? '');
        $label = ReminderJob::statusLabel($status);
        $actions = [];

        if (in_array($status, [ReminderJob::STATUS_PENDING, ReminderJob::STATUS_FAILED], true))
        {
            $id = absint($item->id ?? 0);
            $actions['run'] = sprintf(
                '<a href="%1$s">%2$s</a>',
                esc_url(wp_nonce_url(add_query_arg([
                    'action' => ReminderActions::ACTION_RUN,
                    'job_id' => $id,
                ], admin_url('admin-post.php')), ReminderActions::NONCE_RUN . '_' . $id)),
                esc_html__('Run now', 'daytidy')
            );
        }

        return $this->badge($label, 'status-' . $status) . $this->row_actions($actions);
    }

    private function postLink(int $post_id, string $fallback): string
    {
        if (!$post_id) return '';

        $title = get_the_title($post_id);
        $url = get_edit_post_link($post_id, '');
        if (!$url) return esc_html($title ?: $fallback . ' #' . $post_id);

        return sprintf(
            '<a href="%1$s">%2$s</a>',
            esc_url($url),
            esc_html($title ?: $fallback . ' #' . $post_id)
        );
    }

    private function badge(string $label, string $type): string
    {
        $tone = in_array($type, ['status-sent', 'status-completed'], true)
            ? 'success'
            : ($type === 'status-failed' ? 'danger' : 'neutral');

        return Badge::render([
            'class' => 'daytidy-notification-badge daytidy-notification-badge-' . sanitize_html_class($type),
            'label' => $label,
            'tone' => $tone,
        ]);
    }
}
