<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;

use Webilia\UI\Notice;

use DayTidy\Assets;
use DayTidy\Calendar\AdminLinks as CalendarFeedLinks;
use DayTidy\Calendar\TokenService as CalendarTokenService;
use DayTidy\Capabilities;
use DayTidy\Data\ResourceExceptionTypes;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceTypes;
use DayTidy\Data\Weekdays;
use DayTidy\Menu\Base;
use DayTidy\Menu\Tables\Resources as ResourcesTable;
use DayTidy\Posts\Offering;
use DayTidy\Resources\AvailabilityWindow;
use DayTidy\Resources\ExceptionPeriod;
use DayTidy\Resources\Repository;
use DayTidy\Resources\Resource;
use DateTimeZone;
use Webilia\WP\Interfaces\Initiable;

class Resources extends Base implements Initiable
{
    const PAGE = 'daytidy-resources';
    const NONCE_ACTION = 'daytidy-resource-admin';
    const BULK_NONCE_ACTION = 'bulk-daytidy-resources';
    const BULK_NONCE_FIELD = 'daytidy_resource_bulk_nonce';

    private Repository $repository;

    public function __construct(?Repository $repository = null)
    {
        parent::__construct([
            'parent' => '',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_RESOURCES,
            'slug' => self::PAGE,
            'callback' => [$this, 'output'],
            'position' => 4.5,
        ]);

        $this->repository = $repository ?: new Repository();
    }

    public function label(): string
    {
        return esc_html__('Resources', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Resources', 'daytidy');
    }

    public function init(): void
    {
        add_action('admin_post_daytidy_resource_save', [$this, 'save']);
        add_action('admin_post_daytidy_resource_delete', [$this, 'delete']);
        add_action('load-admin_page_' . self::PAGE, [$this, 'load']);
        add_filter('set-screen-option', [$this, 'setScreenOption'], 10, 3);
    }

    public function output(): void
    {
        if ($this->isFormView())
        {
            $this->outputForm();
            return;
        }

        $message = $this->message();
        $scopes = ResourceScopes::get();
        $show_scopes = count($scopes) > 1;
        $offerings = $this->offerings();
        $types = ResourceTypes::get();
        $status = $this->resourceStatus();
        $created_month = $this->createdMonth();
        $created_months = $this->resourceCreatedMonths();
        $table = new ResourcesTable(
            $this->repository,
            $types,
            $offerings,
            $show_scopes,
            $status,
            $created_month,
            $created_months
        );
        $table->prepare_items();
        $add_url = $this->addUrl();

        $this->print('menus.resources.index', compact(
            'table',
            'message',
            'add_url',
            'status'
        ));
    }

    /** @return array{title: string, actions: array<int, array<string, string>>} */
    public function header(): array
    {
        $resource = $this->isFormView() && $this->selectedResourceId() > 0
            ? $this->repository->resource($this->selectedResourceId()) : null;
        return [
            'title' => $this->isFormView()
                ? ($resource ? __('Edit Resource', 'daytidy') : __('Add Resource', 'daytidy'))
                : __('Resources', 'daytidy'),
            'actions' => !$this->isFormView() || $resource
                ? [['label' => __('Add Resource', 'daytidy'), 'url' => $this->addUrl()]] : [],
        ];
    }

    public function load(): void
    {
        $screen = get_current_screen();
        if (!$screen) return;

        if ($this->isFormView())
        {
            (new Assets())->media();
            return;
        }

        $this->processBulkAction();

        add_screen_option('per_page', [
            'default' => 20,
            'label' => esc_html__('Resources', 'daytidy'),
            'option' => 'daytidy_resources_per_page',
        ]);
    }

    /**
     * @param mixed $status
     * @param mixed $value
     * @return mixed
     */
    public function setScreenOption($status, string $option, $value)
    {
        if ($option !== 'daytidy_resources_per_page') return $status;

        return max(1, min(200, absint($value)));
    }

    private function outputForm(): void
    {
        $selected_id = $this->selectedResourceId();
        $configuration_revision = $selected_id ? EditorRevision::resource($selected_id) : '';
        $resource = $selected_id > 0 ? $this->repository->resource($selected_id) : null;
        $message = $this->message();

        if ($selected_id > 0 && !$resource)
        {
            $selected_id = 0;
            $message .= $this->notice(__('Resource not found.', 'daytidy'), 'error');
        }

        $availability = $resource ? $this->repository->availability($resource->id()) : [];
        $exceptions = $resource ? $this->repository->exceptions($resource->id()) : [];

        $scopes = ResourceScopes::get();
        $show_scopes = count($scopes) > 1 || ($resource && $resource->scope() !== ResourceScopes::GLOBAL);
        $offerings = $this->offerings();
        $types = ResourceTypes::get();
        $exception_types = ResourceExceptionTypes::get();
        $weekdays = Weekdays::get();
        $timezones = DateTimeZone::listIdentifiers();
        $availability_rows = $this->availabilityRows($availability, !$resource);
        $exception_rows = $this->exceptionRows($exceptions, !$resource);
        $site_timezone = wp_timezone_string();
        $add_url = $this->addUrl();
        $calendar_feed = $resource ? (new CalendarFeedLinks())->control(
            CalendarTokenService::SCOPE_RESOURCE,
            $resource->id(),
            esc_html__('Subscribe to bookings assigned to this resource.', 'daytidy'),
            admin_url('admin.php?page=' . self::PAGE . '&action=edit&id=' . $resource->id())
        ) : '';

        $this->print('menus.resources.form', compact(
            'resource',
            'selected_id',
            'configuration_revision',
            'message',
            'scopes',
            'show_scopes',
            'offerings',
            'types',
            'exception_types',
            'weekdays',
            'timezones',
            'availability_rows',
            'exception_rows',
            'site_timezone',
            'add_url',
            'calendar_feed'
        ));
    }

    public function save(): void
    {
        $this->authorize();
        try { $result = (new WriteLock())->run(fn(): array => $this->saveResource()); }
        catch (ServiceError $error) { $result = ['daytidy_message' => 'error']; }

        $this->redirect($result);
    }

    /** @return array<mixed> */
    private function saveResource(): array
    {
        $resource_id = $this->requestResourceId($_POST);
        if ($resource_id && !EditorRevision::matches($_POST[EditorRevision::FIELD] ?? null, EditorRevision::resource($resource_id)))
            return ['action' => 'edit', 'id' => $resource_id, 'daytidy_message' => 'stale_revision'];

        $data = $this->resourceData();

        if (trim((string) ($data['name'] ?? '')) === '')
        {
            return [
                'action' => $resource_id > 0 ? 'edit' : 'add',
                'id' => $resource_id ?: false,
                'daytidy_message' => 'missing_name',
            ];
        }

        if ($data['scope'] === ResourceScopes::OFFERING && absint($data['offering_id'] ?? 0) <= 0)
        {
            return [
                'action' => $resource_id > 0 ? 'edit' : 'add',
                'id' => $resource_id ?: false,
                'daytidy_message' => 'missing_offering',
            ];
        }

        if ($this->repository->duplicateResourceId(
            (string) $data['name'],
            (string) $data['scope'],
            absint($data['offering_id'] ?? 0) ?: null,
            $resource_id
        ))
        {
            return [
                'action' => $resource_id > 0 ? 'edit' : 'add',
                'id' => $resource_id ?: false,
                'daytidy_message' => 'duplicate_resource',
            ];
        }

        if ($resource_id > 0)
        {
            $saved = $this->repository->updateResource($resource_id, $data);
            $message = $saved ? 'saved' : 'error';
        }
        else
        {
            $resource_id = $this->repository->createResource($data);
            $saved = $resource_id > 0;
            $message = $saved ? 'created' : 'error';
        }

        if (!$saved && $this->repository->duplicateResourceId(
            (string) $data['name'],
            (string) $data['scope'],
            absint($data['offering_id'] ?? 0) ?: null,
            $resource_id
        )) $message = 'duplicate_resource';

        if ($saved)
        {
            $this->repository->replaceAvailability($resource_id, $this->postedAvailability());
            $this->repository->replaceExceptions($resource_id, $this->postedExceptions());
        }

        return [
            'action' => $resource_id > 0 ? 'edit' : 'add',
            'id' => $resource_id ?: false,
            'daytidy_message' => $message,
        ];
    }

    public function delete(): void
    {
        $this->authorize();

        $resource_id = $this->requestResourceId($_REQUEST);
        try
        {
            $deleted = $resource_id > 0 && (new WriteLock())->run(fn(): bool => $this->repository->deleteResource($resource_id));
        }
        catch (ServiceError $error) { $deleted = false; }

        $this->redirect([
            'daytidy_message' => $deleted ? 'deleted' : 'delete_error',
        ]);
    }

    private function processBulkAction(): void
    {
        $action = $this->bulkAction();
        if (!in_array($action, ['activate', 'deactivate', 'delete'], true)) return;

        check_admin_referer(self::BULK_NONCE_ACTION, self::BULK_NONCE_FIELD);

        $ids = $this->requestIds('resource');
        try { $changed = (new WriteLock())->run(fn(): int => $this->changeResources($ids, $action)); }
        catch (ServiceError $error) { $changed = 0; }

        $this->redirect([
            'resource_status' => $this->resourceStatus() === 'all' ? false : $this->resourceStatus(),
            'm' => $this->createdMonth() ?: false,
            'daytidy_message' => $this->bulkMessage($action, $changed),
        ]);
    }

    /** @param array<mixed> $ids */
    private function changeResources(array $ids, string $action): int
    {
        $changed = 0;

        foreach ($ids as $id)
        {
            if ($action === 'delete' && $this->repository->deleteResource($id)) $changed++;
            if ($action === 'activate' && $this->repository->updateResource($id, ['active' => true])) $changed++;
            if ($action === 'deactivate' && $this->repository->updateResource($id, ['active' => false])) $changed++;
        }

        return $changed;
    }

    private function bulkMessage(string $action, int $changed): string
    {
        if ($changed <= 0) return $action === 'delete' ? 'delete_error' : 'error';
        if ($action === 'activate') return 'bulk_activated';
        if ($action === 'deactivate') return 'bulk_deactivated';

        return 'bulk_deleted';
    }

    private function authorize(): void
    {
        if (!current_user_can(Capabilities::MANAGE_RESOURCES)) wp_die(esc_html__('You do not have permission to manage resources.', 'daytidy'));

        check_admin_referer(self::NONCE_ACTION);
    }

    /**
     * @return array<string, mixed>
     */
    private function resourceData(): array
    {
        $data = $this->postArray('daytidy_resource');

        return [
            'name' => $data['name'] ?? '',
            'description' => $this->resourceDescription(),
            'type' => $data['type'] ?? ResourceTypes::GENERIC,
            'scope' => $this->resourceScope($data['scope'] ?? ResourceScopes::GLOBAL),
            'offering_id' => $data['offering_id'] ?? null,
            'owner_user_id' => $this->firstId($data['owner_user_id'] ?? null),
            'wp_user_id' => $this->firstId($data['wp_user_id'] ?? null),
            'image_id' => $data['image_id'] ?? null,
            'timezone' => $data['timezone'] ?? null,
            'capacity' => $data['capacity'] ?? 1,
            'active' => !empty($data['active']),
        ];
    }

    private function resourceDescription(): string
    {
        if (!isset($_POST['daytidy_resource']) || !is_array($_POST['daytidy_resource'])) return '';

        $data = wp_unslash($_POST['daytidy_resource']);
        if (!is_array($data) || !isset($data['description']) || !is_scalar($data['description'])) return '';

        return wp_kses_post((string) $data['description']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function postedAvailability(): array
    {
        $rows = [];
        $seen_weekdays = [];
        $weekdays = Weekdays::get();

        foreach ($this->postArray('daytidy_resource_availability') as $row)
        {
            if (!is_array($row)) continue;

            $weekday = strtoupper((string) ($row['weekday'] ?? Weekdays::MONDAY));
            if (!array_key_exists($weekday, $weekdays)) $weekday = Weekdays::MONDAY;
            if (isset($seen_weekdays[$weekday])) continue;

            $starts_at = trim((string) ($row['starts_at'] ?? ''));
            $ends_at = trim((string) ($row['ends_at'] ?? ''));
            if ($starts_at === '' && $ends_at === '') continue;

            $rows[] = [
                'weekday' => $weekday,
                'starts_at' => $starts_at,
                'ends_at' => $ends_at,
                'capacity' => $row['capacity'] ?? null,
                'active' => !empty($row['active']),
            ];
            $seen_weekdays[$weekday] = true;
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function postedExceptions(): array
    {
        $rows = [];

        foreach ($this->postArray('daytidy_resource_exceptions') as $row)
        {
            if (!is_array($row)) continue;

            $starts_at = trim((string) ($row['starts_at'] ?? ''));
            $ends_at = trim((string) ($row['ends_at'] ?? ''));
            if ($starts_at === '' && $ends_at === '') continue;

            $rows[] = [
                'starts_at' => $starts_at,
                'ends_at' => $ends_at,
                'type' => $row['type'] ?? ResourceExceptionTypes::UNAVAILABLE,
                'reason' => $row['reason'] ?? '',
                'capacity' => $row['capacity'] ?? null,
                'active' => !empty($row['active']),
            ];
        }

        return $rows;
    }

    /**
     * @param AvailabilityWindow[] $availability
     * @return array<int, array<string, mixed>>
     */
    private function availabilityRows(array $availability, bool $is_new = false): array
    {
        $rows = [];

        foreach ($availability as $window)
        {
            $row = $window->toArray();
            $row['starts_at'] = substr($row['starts_at'], 0, 5);
            $row['ends_at'] = substr($row['ends_at'], 0, 5);

            if (!isset($rows[$row['weekday']])) $rows[$row['weekday']] = $row;
        }

        $ordered_rows = [];

        foreach (array_keys(Weekdays::get()) as $weekday)
        {
            if (!isset($rows[$weekday]))
            {
                $is_weekend = in_array($weekday, [Weekdays::SATURDAY, Weekdays::SUNDAY], true);
                $rows[$weekday] = [
                    'starts_at' => $is_new ? '09:00' : '',
                    'ends_at' => $is_new ? '17:00' : '',
                    'capacity' => null,
                    'active' => $is_new ? !$is_weekend : true,
                ];
            }

            $row = $rows[$weekday];
            $row['weekday'] = $weekday;
            $ordered_rows[] = $row;
        }

        return $ordered_rows;
    }

    /**
     * @param ExceptionPeriod[] $exceptions
     * @return array<int, array<string, mixed>>
     */
    private function exceptionRows(array $exceptions, bool $is_new = false): array
    {
        $rows = array_map(function (ExceptionPeriod $exception)
        {
            $row = $exception->toArray();
            $row['starts_at'] = $this->datetimeLocal($row['starts_at']);
            $row['ends_at'] = $this->datetimeLocal($row['ends_at']);

            return $row;
        }, $exceptions);

        for ($i = 0; $i < 3; $i++)
        {
            $rows[] = [
                'starts_at' => '',
                'ends_at' => '',
                'type' => $is_new && $i === 0 ? ResourceExceptionTypes::AVAILABLE : ResourceExceptionTypes::UNAVAILABLE,
                'reason' => '',
                'capacity' => null,
                'active' => true,
            ];
        }

        return $rows;
    }

    private function selectedResourceId(): int
    {
        return $this->requestResourceId($_GET);
    }

    private function isFormView(): bool
    {
        $action = $this->pageAction();

        return in_array($action, ['add', 'edit'], true) || $this->selectedResourceId() > 0;
    }

    private function pageAction(): string
    {
        return isset($_REQUEST['action']) && is_scalar($_REQUEST['action'])
            ? sanitize_key(wp_unslash($_REQUEST['action']))
            : '';
    }

    private function bulkAction(): string
    {
        $action = $this->pageAction();
        if ($action === '-1')
        {
            $action = isset($_REQUEST['action2']) && is_scalar($_REQUEST['action2'])
                ? sanitize_key(wp_unslash($_REQUEST['action2']))
                : '';
        }

        return $action;
    }

    private function resourceStatus(): string
    {
        $status = isset($_GET['resource_status']) && is_scalar($_GET['resource_status'])
            ? sanitize_key(wp_unslash($_GET['resource_status']))
            : 'all';

        return in_array($status, ['active', 'inactive'], true) ? $status : 'all';
    }

    private function createdMonth(): string
    {
        $month = isset($_GET['m']) && is_scalar($_GET['m'])
            ? (string) preg_replace('/\D+/', '', sanitize_text_field(wp_unslash($_GET['m'])))
            : '';
        if (strlen($month) !== 6) return '';

        $year = (int) substr($month, 0, 4);
        $month_number = (int) substr($month, 4, 2);

        return $year > 0 && $month_number >= 1 && $month_number <= 12 ? $month : '';
    }

    private function addUrl(): string
    {
        return add_query_arg(
            [
                'page' => self::PAGE,
                'action' => 'add',
            ],
            admin_url('admin.php')
        );
    }

    /**
     * @return array<int, string>
     */
    private function offerings(): array
    {
        $posts = get_posts([
            'post_type' => Offering::PT,
            'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'fields' => 'ids',
        ]);

        $offerings = [];

        foreach ($posts as $post_id)
        {
            $post_id = absint($post_id);
            if ($post_id <= 0) continue;

            $title = get_the_title($post_id);
            // translators: Placeholder values.
            $offerings[$post_id] = $title !== '' ? $title : sprintf(esc_html__('Offering #%d', 'daytidy'), $post_id);
        }

        return $offerings;
    }

    /**
     * @return array<int|string, array{label: string, count: int}>
     */
    private function resourceCreatedMonths(): array
    {
        $months = [];

        foreach ($this->repository->resources(['limit' => 0]) as $resource)
        {
            $timestamp = strtotime($resource->createdAt());
            if (!$timestamp) continue;

            $value = wp_date('Ym', $timestamp);
            if (!isset($months[$value]))
            {
                $label = wp_date('F Y', $timestamp);
                if (!is_string($label)) continue;

                $months[$value] = [
                    'label' => $label,
                    'count' => 0,
                ];
            }

            $months[$value]['count']++;
        }

        krsort($months);

        return $months;
    }

    /**
     * @param mixed $scope
     */
    private function resourceScope($scope): string
    {
        $scope = ResourceScopes::normalize((string) $scope);

        return ResourceScopes::enabled($scope) ? $scope : ResourceScopes::GLOBAL;
    }

    /**
     * @return array<mixed>
     */
    private function postArray(string $key): array
    {
        if (!isset($_POST[$key]) || !is_array($_POST[$key])) return [];

        $value = map_deep(wp_unslash($_POST[$key]), 'sanitize_text_field');

        return is_array($value) ? $value : [];
    }

    /**
     * @return int[]
     */
    private function requestIds(string $key): array
    {
        if (!isset($_REQUEST[$key]) || !is_array($_REQUEST[$key])) return [];

        $ids = [];
        $values = array_map('absint', wp_unslash($_REQUEST[$key]));

        foreach ($values as $id)
        {
            $id = absint($id);
            if ($id > 0) $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param mixed $value
     */
    private function firstId($value): ?int
    {
        if (is_array($value))
        {
            $value = reset($value);
        }

        $id = absint($value);

        return $id > 0 ? $id : null;
    }

    /**
     * @param array<string, mixed> $args
     */
    private function redirect(array $args = []): void
    {
        if (isset($args['resource_id']) && !isset($args['id']))
        {
            $args['id'] = $args['resource_id'];
            unset($args['resource_id']);
        }

        $url = admin_url('admin.php?page=' . self::PAGE);
        $url = add_query_arg(array_filter($args), $url);

        wp_safe_redirect($url);
        exit;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function requestResourceId(array $source): int
    {
        $requested_id = wp_unslash($source['id'] ?? ($source['resource_id'] ?? 0));

        return is_scalar($requested_id) ? absint($requested_id) : 0;
    }

    private function datetimeLocal(string $value): string
    {
        $value = trim($value);
        if ($value === '') return '';

        return str_replace(' ', 'T', substr($value, 0, 16));
    }

    private function message(): string
    {
        $message = isset($_GET['daytidy_message']) && is_scalar($_GET['daytidy_message'])
            ? sanitize_key(wp_unslash($_GET['daytidy_message']))
            : '';

        if ($message === 'created') return $this->notice(__('Resource created.', 'daytidy'));
        if ($message === 'saved') return $this->notice(__('Resource saved.', 'daytidy'));
        if ($message === 'deleted') return $this->notice(__('Resource deleted.', 'daytidy'));
        if ($message === 'bulk_activated') return $this->notice(__('Resources activated.', 'daytidy'));
        if ($message === 'bulk_deactivated') return $this->notice(__('Resources deactivated.', 'daytidy'));
        if ($message === 'bulk_deleted') return $this->notice(__('Resources deleted.', 'daytidy'));
        if ($message === 'stale_revision')
            return $this->notice(__('The resource changed while you were editing. Review the current values before saving.', 'daytidy'), 'error');
        if ($message === 'missing_name') return $this->notice(__('Resource name is required.', 'daytidy'), 'error');
        if ($message === 'duplicate_resource') return $this->notice(__('A resource with this name already exists in this scope.', 'daytidy'), 'error');
        if ($message === 'missing_offering')
        {
            return $this->notice(__('Offering-owned resources must be attached to an offering.', 'daytidy'), 'error');
        }

        if ($message === 'delete_error') return $this->notice(__('Resource could not be deleted.', 'daytidy'), 'error');
        if ($message === 'error') return $this->notice(__('Resource could not be saved.', 'daytidy'), 'error');

        return '';
    }

    private function notice(string $message, string $type = 'success'): string
    {
        $type = in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info';

        return Notice::render(['tone' => $type === 'error' ? 'danger' : $type, 'message' => $message, 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]);
    }
}
