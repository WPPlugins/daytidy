<?php
namespace DayTidy\Menu\Tables;

use DayTidy\Html;
defined('ABSPATH') || exit;

use DayTidy\Data\ResourceScopes;
use DayTidy\Menu\Menus\Resources as ResourcesMenu;
use DayTidy\Resources\Repository;
use DayTidy\Resources\Resource;
use WP_List_Table;

if (!class_exists('WP_List_Table'))
{
    $list_table_path = defined('ABSPATH')
        ? ABSPATH . 'wp-admin/includes/class-wp-list-table.php'
        : dirname(__DIR__, 6) . '/wp-admin/includes/class-wp-list-table.php';

    if (is_file($list_table_path)) require_once $list_table_path;
}

class Resources extends WP_List_Table
{
    private Repository $repository;

    /**
     * @var array<string, string>
     */
    private array $types;

    /**
     * @var array<int, string>
     */
    private array $offerings;

    private bool $show_scopes;

    private string $status;

    private string $created_month;

    /**
     * @var array<int|string, array{label: string, count: int}>
     */
    private array $created_months;

    /**
     * @param array<string, string> $types
     * @param array<int, string> $offerings
     * @param array<int|string, array{label: string, count: int}> $created_months
     */
    public function __construct(
        Repository $repository,
        array $types,
        array $offerings,
        bool $show_scopes,
        string $status = 'all',
        string $created_month = '',
        array $created_months = []
    )
    {
        parent::__construct([
            'singular' => 'resource',
            'plural' => 'resources',
            'ajax' => false,
        ]);

        $this->repository = $repository;
        $this->types = $types;
        $this->offerings = $offerings;
        $this->show_scopes = $show_scopes;
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->created_month = preg_match('/^\d{6}$/', $created_month) ? $created_month : '';
        $this->created_months = $created_months;
    }

    public function prepare_items(): void
    {
        $per_page = $this->get_items_per_page('daytidy_resources_per_page', 20);
        $current_page = $this->get_pagenum();
        $args = [
            'limit' => 0,
            'search' => $this->searchTerm(),
        ];

        if ($this->status === 'active') $args['active'] = true;
        if ($this->status === 'inactive') $args['active'] = false;
        if ($this->created_month !== '') $args['created_month'] = $this->created_month;

        $items = $this->repository->resources($args);

        $this->sortItems($items);

        $total_items = count($items);
        $this->items = array_slice($items, ($current_page - 1) * $per_page, $per_page);
        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns(), 'name'];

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
        $columns = [
            'cb' => '<input type="checkbox" class="daytidy-checkbox ' . Html::get_daytidy_class('fields', 'admin') . '" />',
            'name' => esc_html__('Name', 'daytidy'),
            'type' => esc_html__('Type', 'daytidy'),
        ];

        if ($this->show_scopes)
        {
            $columns['scope'] = esc_html__('Scope', 'daytidy');
            $columns['offering'] = esc_html__('Offering', 'daytidy');
        }

        $columns['capacity'] = esc_html__('Capacity', 'daytidy');
        $columns['status'] = esc_html__('Status', 'daytidy');

        return $columns;
    }

    /**
     * @return array<string, string>
     */
    public function get_views(): array
    {
        $counts = $this->counts();

        return [
            'all' => $this->viewLink('all', esc_html__('All', 'daytidy'), $counts['all']),
            'active' => $this->viewLink('active', esc_html__('Active', 'daytidy'), $counts['active']),
            'inactive' => $this->viewLink('inactive', esc_html__('Inactive', 'daytidy'), $counts['inactive']),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function get_sortable_columns(): array
    {
        return [
            'name' => ['name', true],
            'type' => ['type', false],
            'scope' => ['scope', false],
            'offering' => ['offering', false],
            'capacity' => ['capacity', false],
            'status' => ['status', false],
        ];
    }

    public function no_items(): void
    {
        esc_html_e('No resources found.', 'daytidy');
    }

    /**
     * @return array<string, string>
     */
    protected function get_bulk_actions(): array
    {
        return [
            'activate' => esc_html__('Activate', 'daytidy'),
            'deactivate' => esc_html__('Deactivate', 'daytidy'),
            'delete' => esc_html__('Delete', 'daytidy'),
        ];
    }

    /**
     * @param string $which
     */
    protected function extra_tablenav($which): void
    {
        if ($which !== 'top') return;

        echo '<div class="alignleft actions">';
        $this->createdMonthDropdown();
        submit_button(esc_html__('Filter', 'daytidy'), '', 'filter_action', false, [
            'id' => 'post-query-submit',
        ]);
        echo '</div>';
    }

    /**
     * @param mixed $item
     */
    public function column_default($item, $column_name): string
    {
        if (!$item instanceof Resource) return '';

        if ($column_name === 'type') return esc_html($this->types[$item->type()] ?? $item->type());
        if ($column_name === 'scope') return esc_html(ResourceScopes::label($item->scope()));
        if ($column_name === 'offering') return $this->offeringColumn($item);
        if ($column_name === 'capacity') return esc_html((string) $item->capacity());
        if ($column_name === 'status') return $this->statusBadge($item);

        return '';
    }

    /**
     * @param mixed $item
     */
    public function column_cb($item): string
    {
        if (!$item instanceof Resource) return '';

        return sprintf(
            '<input type="checkbox" class="daytidy-checkbox ' . Html::get_daytidy_class('fields', 'admin') . '" name="resource[]" value="%1$d" aria-label="%2$s" />',
            $item->id(),
            // translators: Placeholder values.
            esc_attr(sprintf(__('Select %s', 'daytidy'), $item->name()))
        );
    }

    public function column_name(Resource $item): string
    {
        $edit_url = add_query_arg(
            [
                'page' => ResourcesMenu::PAGE,
                'action' => 'edit',
                'id' => $item->id(),
            ],
            admin_url('admin.php')
        );
        $delete_url = wp_nonce_url(
            add_query_arg(
                [
                    'action' => 'daytidy_resource_delete',
                    'id' => $item->id(),
                ],
                admin_url('admin-post.php')
            ),
            ResourcesMenu::NONCE_ACTION
        );
        $actions = [
            'edit' => sprintf(
                '<a href="%1$s">%2$s</a>',
                esc_url($edit_url),
                esc_html__('Edit', 'daytidy')
            ),
            'delete' => sprintf(
                '<a href="%1$s" class="submitdelete" onclick="return confirm(\'%2$s\');">%3$s</a>',
                esc_url($delete_url),
                esc_js(__('Delete this resource?', 'daytidy')),
                esc_html__('Delete', 'daytidy')
            ),
        ];

        return sprintf(
            '<strong><a class="row-title" href="%1$s">%2$s</a></strong>%3$s',
            esc_url($edit_url),
            esc_html($item->name()),
            $this->row_actions($actions)
        );
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'all' => count($this->repository->resources(['limit' => 0])),
            'active' => count($this->repository->resources(['limit' => 0, 'active' => true])),
            'inactive' => count($this->repository->resources(['limit' => 0, 'active' => false])),
        ];
    }

    private function viewLink(string $status, string $label, int $count): string
    {
        $url = add_query_arg(
            [
                'page' => ResourcesMenu::PAGE,
                'resource_status' => $status === 'all' ? false : $status,
            ],
            admin_url('admin.php')
        );
        $class = $this->status === $status ? ' class="current" aria-current="page"' : '';

        return sprintf(
            '<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
            esc_url($url),
            $class,
            esc_html($label),
            $count
        );
    }

    private function offeringColumn(Resource $item): string
    {
        $offering_id = $item->offeringId();
        if (!$offering_id) return esc_html__('Any offering', 'daytidy');

        // translators: Placeholder values.
        $title = $this->offerings[$offering_id] ?? sprintf(esc_html__('Offering #%d', 'daytidy'), $offering_id);
        $edit_link = get_edit_post_link($offering_id);

        if (!$edit_link) return esc_html($title);

        return sprintf(
            '<a href="%1$s">%2$s</a>',
            esc_url($edit_link),
            esc_html($title)
        );
    }

    private function statusBadge(Resource $item): string
    {
        $class = $item->active()
            ? 'daytidy-resource-status-pill-active'
            : 'daytidy-resource-status-pill-inactive';
        $label = $item->active() ? __('Active', 'daytidy') : __('Inactive', 'daytidy');

        return sprintf(
            '<span class="daytidy-resource-status-pill %1$s"><span class="daytidy-resource-status-dot" aria-hidden="true"></span><span class="screen-reader-text">%2$s</span></span>',
            esc_attr($class),
            esc_html($label)
        );
    }

    private function createdMonthDropdown(): void
    {
        echo '<label for="filter-by-date" class="screen-reader-text ' . Html::get_daytidy_class('fields-label', 'admin') . '">' .
            esc_html__('Filter by creation date', 'daytidy') .
            '</label>';
        echo '<select class="wui-select daytidy-select ' . Html::get_daytidy_class('fields', 'admin') . '" name="m" id="filter-by-date">';
        printf(
            '<option value="0"%1$s>%2$s</option>',
            selected($this->created_month, '', false),
            esc_html__('All dates', 'daytidy')
        );

        foreach ($this->created_months as $value => $data)
        {
            printf(
                '<option value="%1$s"%2$s>%3$s</option>',
                esc_attr($value),
                selected($this->created_month, $value, false),
                esc_html($data['label'])
            );
        }

        echo '</select>';
    }

    private function searchTerm(): string
    {
        if (!isset($_REQUEST['s'])) return '';

        return is_scalar($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
    }

    /**
     * @param Resource[] $items
     */
    private function sortItems(array &$items): void
    {
        $orderby = $this->currentOrderby();
        $order = $this->currentOrder();

        usort($items, function (Resource $a, Resource $b) use ($orderby, $order)
        {
            $a_value = $this->sortValue($a, $orderby);
            $b_value = $this->sortValue($b, $orderby);

            if (is_numeric($a_value) && is_numeric($b_value))
            {
                $result = (int) $a_value <=> (int) $b_value;
            }
            else
            {
                $result = strnatcasecmp((string) $a_value, (string) $b_value);
            }

            if ($result === 0) $result = $a->id() <=> $b->id();

            return $order === 'desc' ? -$result : $result;
        });
    }

    private function currentOrderby(): string
    {
        $orderby = 'name';
        if (isset($_REQUEST['orderby']))
        {
            $orderby = is_scalar($_REQUEST['orderby']) ? sanitize_key(wp_unslash($_REQUEST['orderby'])) : 'name';
        }

        return array_key_exists($orderby, $this->get_sortable_columns()) ? $orderby : 'name';
    }

    private function currentOrder(): string
    {
        $order = 'asc';
        if (isset($_REQUEST['order']))
        {
            $order = is_scalar($_REQUEST['order']) ? sanitize_key(wp_unslash($_REQUEST['order'])) : 'asc';
        }

        return strtolower($order) === 'desc' ? 'desc' : 'asc';
    }

    /**
     * @return int|string
     */
    private function sortValue(Resource $item, string $orderby)
    {
        if ($orderby === 'type') return $this->types[$item->type()] ?? $item->type();
        if ($orderby === 'scope') return ResourceScopes::label($item->scope());
        if ($orderby === 'offering') return $item->offeringId() ? ($this->offerings[$item->offeringId()] ?? '') : '';
        if ($orderby === 'capacity') return $item->capacity();
        if ($orderby === 'status') return $item->active() ? 1 : 0;

        return $item->name();
    }
}
