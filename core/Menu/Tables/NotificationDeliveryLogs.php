<?php
namespace DayTidy\Menu\Tables;

use DayTidy\Html;
defined('ABSPATH') || exit;

use DOMDocument;
use DOMElement;
use Webilia\UI\Badge;
use Webilia\UI\Modal;
use DayTidy\Modules\Notifications\DeliveryLog;
use DayTidy\Modules\Notifications\DeliveryLogRepository;
use DayTidy\Modules\Notifications\Retry;
use WP_List_Table;

if (!class_exists('WP_List_Table'))
{
    $list_table_path = defined('ABSPATH')
        ? ABSPATH . 'wp-admin/includes/class-wp-list-table.php'
        : dirname(__DIR__, 6) . '/wp-admin/includes/class-wp-list-table.php';

    if (is_file($list_table_path)) require_once $list_table_path;
}

class NotificationDeliveryLogs extends WP_List_Table
{
    private DeliveryLogRepository $repository;

    /**
     * @var mixed[]
     */
    private array $filters;

    /**
     * @param mixed[] $filters
     */
    public function __construct(DeliveryLogRepository $repository, array $filters = [])
    {
        parent::__construct([
            'singular' => 'notification_delivery_log',
            'plural' => 'notification_delivery_logs',
            'ajax' => false,
        ]);

        $this->repository = $repository;
        $this->filters = $filters;
    }

    public function prepare_items(): void
    {
        $per_page = $this->get_items_per_page('daytidy_notification_logs_per_page', 20);
        $current_page = $this->get_pagenum();
        $args = array_merge($this->filters, [
            'limit' => $per_page,
            'offset' => ($current_page - 1) * $per_page,
            'orderby' => isset($_GET['orderby']) ? sanitize_key(wp_unslash($_GET['orderby'])) : 'created_at',
            'order' => isset($_GET['order']) ? sanitize_key(wp_unslash($_GET['order'])) : 'desc',
        ]);

        $this->items = $this->repository->query($args);
        $total_items = $this->repository->count($this->filters);
        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns(), 'created_at'];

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
            'cb' => '<input type="checkbox" class="daytidy-checkbox ' . Html::get_daytidy_class('fields', 'admin') . '" />',
            'created_at' => esc_html__('Date', 'daytidy'),
            'subject' => esc_html__('Subject', 'daytidy'),
            'recipient' => esc_html__('Recipient', 'daytidy'),
            'status' => esc_html__('Status', 'daytidy'),
            'booking_ref' => esc_html__('Booking Ref', 'daytidy'),
            'source' => esc_html__('Source', 'daytidy'),
            'booking' => esc_html__('Booking', 'daytidy'),
            'notification' => esc_html__('Template', 'daytidy'),
            'error' => esc_html__('Error', 'daytidy'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function get_sortable_columns(): array
    {
        return [
            'created_at' => ['created_at', true],
            'status' => ['status', false],
            'source' => ['source', false],
            'recipient' => ['recipient_email', false],
            'booking' => ['booking_id', false],
            'notification' => ['notification_id', false],
        ];
    }

    public function no_items(): void
    {
        esc_html_e('No notification delivery logs found.', 'daytidy');
    }

    /**
     * @return array<string, string>
     */
    protected function get_bulk_actions(): array
    {
        return ['delete' => esc_html__('Delete', 'daytidy')];
    }

    /**
     * @param object $item
     */
    public function column_cb($item): string
    {
        $id = absint($item->id ?? 0);

        return sprintf(
            '<input type="checkbox" class="daytidy-checkbox ' . Html::get_daytidy_class('fields', 'admin') . '" name="delivery_log[]" value="%1$d" aria-label="%2$s" />',
            $id,
            // translators: %d: Delivery log ID.
            esc_attr(sprintf(__('Select delivery log #%d', 'daytidy'), $id))
        );
    }

    protected function extra_tablenav($which): void
    {
        if ($which !== 'top') return;

        echo '<div class="alignleft actions daytidy-list-filter-controls daytidy-notification-table-filters daytidy-notification-table-filters--delivery">';
        echo '<label class="' . Html::get_daytidy_class('fields-label', 'admin') . ' screen-reader-text" for="daytidy-delivery-filter-booking">' . esc_html__('Booking Ref', 'daytidy') . '</label>';
        printf(
            '<input id="daytidy-delivery-filter-booking" type="text" class="wui-input daytidy-input daytidy-list-filter-control ' . Html::get_daytidy_class('fields', 'admin') . ' daytidy-notification-booking-filter" name="booking_ref" value="%1$s" placeholder="%2$s">',
            esc_attr((string) ($this->filters['booking_ref'] ?? '')),
            esc_attr__('Booking Ref', 'daytidy')
        );
        echo '<label class="' . Html::get_daytidy_class('fields-label', 'admin') . ' screen-reader-text" for="daytidy-delivery-filter-recipient">' . esc_html__('Recipient email', 'daytidy') . '</label>';
        printf(
            '<input id="daytidy-delivery-filter-recipient" type="search" class="wui-input daytidy-input daytidy-list-filter-control ' . Html::get_daytidy_class('fields', 'admin') . ' daytidy-notification-recipient-filter" name="recipient" value="%1$s" placeholder="%2$s">',
            esc_attr((string) ($this->filters['recipient'] ?? '')),
            esc_attr__('Recipient email', 'daytidy')
        );
        $this->selectFilter('status', esc_html__('All Statuses', 'daytidy'), [
            DeliveryLog::STATUS_SENT => DeliveryLog::statusLabel(DeliveryLog::STATUS_SENT),
            DeliveryLog::STATUS_FAILED => DeliveryLog::statusLabel(DeliveryLog::STATUS_FAILED),
            DeliveryLog::STATUS_SKIPPED => DeliveryLog::statusLabel(DeliveryLog::STATUS_SKIPPED),
        ]);
        $this->selectFilter('source', esc_html__('All Sources', 'daytidy'), [
            DeliveryLog::SOURCE_EVENT => DeliveryLog::sourceLabel(DeliveryLog::SOURCE_EVENT),
            DeliveryLog::SOURCE_TEST => DeliveryLog::sourceLabel(DeliveryLog::SOURCE_TEST),
            DeliveryLog::SOURCE_RETRY => DeliveryLog::sourceLabel(DeliveryLog::SOURCE_RETRY),
            DeliveryLog::SOURCE_REMINDER => DeliveryLog::sourceLabel(DeliveryLog::SOURCE_REMINDER),
        ]);
        echo '<button type="submit" class="wui-button--secondary daytidy-button daytidy-button--secondary" name="filter_action" id="post-query-submit" value="1">' . esc_html__('Filter', 'daytidy') . '</button>';
        echo '</div>';
    }

    /**
     * @param object $item
     */
    public function column_default($item, $column_name): string
    {
        if ($column_name === 'created_at') return esc_html(get_date_from_gmt((string) ($item->created_at ?? ''), 'Y-m-d H:i:s'));
        if ($column_name === 'status') return $this->badge(DeliveryLog::statusLabel((string) ($item->status ?? '')), 'status-' . (string) ($item->status ?? ''));
        if ($column_name === 'source') return $this->badge(DeliveryLog::sourceLabel((string) ($item->source ?? '')), 'neutral');
        if ($column_name === 'recipient') return esc_html($this->recipient($item));
        if ($column_name === 'subject') return $this->subject($item);
        if ($column_name === 'booking_ref') return esc_html((string) get_post_meta(absint($item->booking_id ?? 0), 'daytidy_ref', true));
        if ($column_name === 'booking') return $this->postLink(absint($item->booking_id ?? 0), esc_html__('Booking', 'daytidy'));
        if ($column_name === 'notification') return $this->postLink(absint($item->notification_id ?? 0), esc_html__('Template', 'daytidy'));
        if ($column_name === 'error') return esc_html((string) ($item->error_message ?? ''));

        return '';
    }

    /**
     * @param object $item
     */
    public function column_status($item): string
    {
        $status = (string) ($item->status ?? '');
        $label = DeliveryLog::statusLabel($status);
        $actions = [];

        if ($status === DeliveryLog::STATUS_FAILED)
        {
            $id = absint($item->id ?? 0);
            if ((new Retry())->canRetry($item))
            {
                $actions['retry'] = sprintf(
                    '<a href="%1$s">%2$s</a>',
                    esc_url(wp_nonce_url(add_query_arg([
                        'action' => Retry::ACTION,
                        'log_id' => $id,
                    ], admin_url('admin-post.php')), Retry::NONCE . '_' . $id)),
                    esc_html__('Retry', 'daytidy')
                );
            }
        }

        return $this->badge($label, 'status-' . $status) . $this->row_actions($actions);
    }

    /**
     * @param array<string, string> $options
     */
    private function selectFilter(string $name, string $empty, array $options): void
    {
        $selected = (string) ($this->filters[$name] ?? '');

        printf('<label class="' . Html::get_daytidy_class('fields-label', 'admin') . ' screen-reader-text" for="daytidy-delivery-filter-%1$s">%2$s</label><select id="daytidy-delivery-filter-%1$s" class="wui-select daytidy-select daytidy-list-filter-control ' . Html::get_daytidy_class('fields', 'admin') . ' daytidy-notification-select-filter" name="%1$s"><option value="">%2$s</option>', esc_attr($name), esc_html($empty));
        foreach ($options as $value => $label)
        {
            printf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr($value),
                selected($selected, $value, false),
                esc_html($label)
            );
        }

        echo '</select>';
    }

    /**
     * @param object $item
     */
    private function recipient($item): string
    {
        $email = (string) ($item->recipient_email ?? '');
        $name = trim((string) ($item->recipient_name ?? ''));

        return $name !== '' ? $name . ' <' . $email . '>' : $email;
    }

    /**
     * @param object $item
     */
    private function subject($item): string
    {
        $id = absint($item->id ?? 0);
        $subject = (string) ($item->subject ?? '');
        $label = $subject !== '' ? $subject : esc_html__('(no subject)', 'daytidy');
        $modal_id = 'daytidy-notification-delivery-log-' . $id;
        $body = trim((string) ($item->body ?? ''));
        $preview = $body !== ''
            ? wp_kses_post($body)
            : sprintf(
                '<p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-text-neutral-600 daytidy-notification-delivery-empty-body">%s</p>',
                esc_html__('No email content was recorded for this delivery log.', 'daytidy')
            );
        $rows = sprintf('<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html__('Subject', 'daytidy'), esc_html($label));
        foreach ($this->emailContentRows($preview) as $row)
        {
            $rows .= sprintf(
                '<tr><th scope="row">%1$s</th><td><div class="daytidy-notification-delivery-email-preview">%2$s</div></td></tr>',
                esc_html($row['label']),
                $row['html']
            );
        }

        return sprintf(
            '<a href="#%1$s" class="daytidy-notification-delivery-subject" data-wui-modal-open="#%1$s" aria-controls="%1$s" aria-haspopup="dialog" aria-expanded="false">%2$s</a>%3$s',
            esc_attr($modal_id),
            esc_html($label),
            Modal::render([
                'mount_to_body' => true,
                'close_label' => __('Close', 'daytidy'),
                'class' => 'daytidy-ui',
                'id' => $modal_id,
                'title' => esc_html__('Email content', 'daytidy'),
                'size' => 'large',
                'body_class' => 'daytidy-notification-delivery-email-modal-body',
                'body_html' => sprintf(
                    '<table class="daytidy-table daytidy-notification-delivery-email-table"><tbody>%s</tbody></table>',
                    $rows
                ),
            ])
        );
    }

    /**
     * @return array<int, array{label: string, html: string}>
     */
    private function emailContentRows(string $body): array
    {
        $content_label = __('Content', 'daytidy');
        if (!class_exists(DOMDocument::class)) return [['label' => $content_label, 'html' => $body]];

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous_errors = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="utf-8" ?><div id="daytidy-email-body">' . $body . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous_errors);
        if (!$loaded) return [['label' => $content_label, 'html' => $body]];

        $root = $document->getElementById('daytidy-email-body');
        if (!$root) return [['label' => $content_label, 'html' => $body]];

        $rows = [];
        $current_label = $content_label;
        $current_html = '';
        foreach ($root->childNodes as $node)
        {
            $html = trim((string) $document->saveHTML($node));
            if ($html === '' || ($node instanceof DOMElement && strtolower($node->tagName) === 'p' && trim($node->textContent) === '' && !$node->getElementsByTagName('img')->length)) continue;

            $first = $node->firstChild;
            while ($first && $first->nodeType === XML_TEXT_NODE && trim($first->textContent) === '') $first = $first->nextSibling;
            if ($node instanceof DOMElement && strtolower($node->tagName) === 'p' && $first instanceof DOMElement && in_array(strtolower($first->tagName), ['strong', 'b'], true)
                && preg_match('/^(.+):\s*$/u', trim($first->textContent), $matches))
            {
                if ($current_html !== '') $rows[] = ['label' => $current_label, 'html' => $current_html];
                $current_label = trim($matches[1]);
                $current_html = '';
                for ($value = $first->nextSibling; $value; $value = $value->nextSibling) $current_html .= (string) $document->saveHTML($value);
                $current_html = trim($current_html);
                if ($current_html !== '') $current_html = '<p class="daytidy-notification-delivery-current">' . $current_html . '</p>';
                continue;
            }

            $current_html .= $html;
        }

        if ($current_html !== '') $rows[] = ['label' => $current_label, 'html' => $current_html];
        return $rows ?: [['label' => $content_label, 'html' => $body]];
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

    /**
     * @return mixed[]
     */
    public function get_hidden_columns(): array
    {
        return [];
    }
}
