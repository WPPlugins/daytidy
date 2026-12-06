<?php
namespace DayTidy\Resources;

use DayTidy\Booking\CapacityLocks;
use DayTidy\Booking\Records;
use DayTidy\Data\ResourceExceptionTypes;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceTypes;
use DayTidy\Data\Weekdays;
use DayTidy\Db;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use Throwable;
use RuntimeException;

class Repository
{
    const RESOURCES_TABLE = 'daytidy_resources';
    const AVAILABILITY_TABLE = 'daytidy_resource_availability';
    const EXCEPTIONS_TABLE = 'daytidy_resource_exceptions';

    private Db $db;
    private bool $resource_batch_active = false;
    private bool $name_collation_loaded = false;
    private string $name_collation = '';

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?: new Db();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createResource(array $data): int
    {
        $payload = $this->resourcePayload($data, true);
        if (!$payload) return 0;
        if ($this->resource_batch_active)
        {
            $inserted = $this->db->insert(self::RESOURCES_TABLE, $payload);

            return $inserted ? $this->db->insertId() : 0;
        }

        if (!$this->lockResourceWrites()) return 0;

        try
        {
            if ($this->duplicateResourceId($payload['name'], $payload['scope'], $payload['offering_id'])) return 0;

            $inserted = $this->db->insert(self::RESOURCES_TABLE, $payload);

            return $inserted ? $this->db->insertId() : 0;
        }
        finally
        {
            $this->unlockResourceWrites();
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateResource(int $id, array $data): bool
    {
        if ($id <= 0) return false;

        $payload = $this->resourcePayload($data, false);
        if (!$payload) return false;
        if ($this->resource_batch_active)
        {
            return $this->db->update(self::RESOURCES_TABLE, $payload, ['id' => $id]) !== false;
        }

        if (array_key_exists('name', $data) || array_key_exists('scope', $data) || array_key_exists('offering_id', $data))
        {
            if (!$this->lockResourceWrites()) return false;

            try
            {
                $resource = $this->resource($id);
                if (!$resource) return false;

                $name = $payload['name'] ?? $resource->name();
                $scope = $payload['scope'] ?? $resource->scope();
                $offering_id = array_key_exists('offering_id', $payload) ? $payload['offering_id'] : $resource->offeringId();
                if ($this->duplicateResourceId($name, $scope, $offering_id, $id)) return false;

                return $this->db->update(self::RESOURCES_TABLE, $payload, ['id' => $id]) !== false;
            }
            finally
            {
                $this->unlockResourceWrites();
            }
        }

        return $this->db->update(self::RESOURCES_TABLE, $payload, ['id' => $id]) !== false;
    }

    /**
     * @param callable():bool $save
     */
    public function saveResourceBatch(callable $save): bool
    {
        if ($this->resource_batch_active || !$this->lockResourceWrites()) return false;

        try
        {
            if ($this->db->query('START TRANSACTION') === false) return false;

            $this->resource_batch_active = true;
            try
            {
                if (!$save())
                {
                    $this->db->query('ROLLBACK');
                    return false;
                }

                if ($this->db->query('COMMIT') !== false) return true;

                $this->db->query('ROLLBACK');
                return false;
            }
            catch (Throwable $e)
            {
                $this->db->query('ROLLBACK');
                throw $e;
            }
            finally
            {
                $this->resource_batch_active = false;
            }
        }
        finally
        {
            $this->unlockResourceWrites();
        }
    }

    /**
     * @param string[] $names
     */
    public function hasDuplicateResourceNames(array $names): bool
    {
        if (count($names) < 2) return false;

        $collation = $this->resourceNameCollation();
        if ($collation === '') return true;

        $charset = explode('_', $collation, 2)[0];
        $expression = "LOWER(TRIM(CONVERT(%s USING $charset))) COLLATE $collation";
        $selects = array_fill(0, count($names), "SELECT $expression AS resource_name");
        $query = 'SELECT COUNT(DISTINCT resource_name) FROM (' . implode(' UNION ALL ', $selects)
            . ') AS proposed_names';
        $unique_count = $this->db->getVar($this->db->prepare($query, $names));

        return $unique_count === null || (int) $unique_count < count($names);
    }

    private function resourceNameCollation(): string
    {
        if ($this->name_collation_loaded) return $this->name_collation;

        $this->name_collation_loaded = true;
        $column = $this->db->getRow("SHOW FULL COLUMNS FROM `#__daytidy_resources` LIKE 'name'");
        $collation = is_object($column) ? (string) ($column->Collation ?? '') : '';
        if (preg_match('/^[a-zA-Z0-9_]+$/', $collation)) $this->name_collation = $collation;

        return $this->name_collation;
    }

    private function lockResourceWrites(): bool
    {
        return (int) $this->db->getVar($this->db->prepare(
            'SELECT GET_LOCK(%s, %d)',
            'daytidy-resources-' . sha1($this->db->table(self::RESOURCES_TABLE)),
            10
        )) === 1;
    }

    private function unlockResourceWrites(): void
    {
        $this->db->getVar($this->db->prepare(
            'SELECT RELEASE_LOCK(%s)',
            'daytidy-resources-' . sha1($this->db->table(self::RESOURCES_TABLE))
        ));
    }

    public function duplicateResourceId(string $name, string $scope, ?int $offering_id = null, int $exclude_id = 0): int
    {
        $name = trim(sanitize_text_field($name));
        if ($name === '') return 0;

        $scope = ResourceScopes::normalize($scope);
        $where = '`scope` = %s AND LOWER(TRIM(`name`)) = LOWER(%s)';
        $values = [$scope, $name];

        if ($scope === ResourceScopes::OFFERING)
        {
            $where .= $offering_id ? ' AND `offering_id` = %d' : ' AND `offering_id` IS NULL';
            if ($offering_id) $values[] = $offering_id;
        }

        if ($exclude_id > 0)
        {
            $where .= ' AND `id` != %d';
            $values[] = $exclude_id;
        }

        return (int) $this->db->getVar($this->db->prepare(
            "SELECT `id` FROM `#__daytidy_resources` WHERE $where LIMIT 1",
            $values
        ));
    }

    public function deleteResource(int $id): bool
    {
        if ($id <= 0) return false;

        $locks = new CapacityLocks($this->db);
        if (!$locks->acquireResources([$id])) return false;
        try
        {
            $capacity = Records::ACTIVE_CAPACITY;
            $active = $this->db->getVar($this->db->prepare(
                "SELECT a.line_id FROM #__daytidy_booking_resources a
                 INNER JOIN #__daytidy_booking_lines l ON l.id=a.line_id
                 WHERE a.resource_id=%d AND $capacity AND l.session_ends_at>UTC_TIMESTAMP() LIMIT 1", $id
            ));
            if ($active || $this->db->wpdb()->last_error) return false;
            if (!$this->deleteAvailability($id) || !$this->deleteException($id)) return false;
            return $this->db->delete(self::RESOURCES_TABLE, ['id' => $id]) !== false;
        }
        finally { $locks->release(); }
    }

    public function resource(int $id): ?Resource
    {
        if ($id <= 0) return null;

        $row = $this->db->getRow(
            $this->db->prepare("SELECT * FROM `#__daytidy_resources` WHERE `id` = %d", $id)
        );

        return is_object($row) ? Resource::fromRecord($row) : null;
    }

    /**
     * Allowlisted stored configuration, before model defaults/normalization. Internal
     * ownership columns authorize reads and MUST NOT be copied to an external DTO.
     * @return list<array<string, mixed>>
     */
    public function configurationRows(string $collection, ?int $resource_id = null, ?int $limit = null, int $after = 0): array
    {
        $columns = [
            'resources' => ['daytidy_resources', 'id,name,type,scope,offering_id,owner_user_id,timezone,capacity,active,description,image_id,wp_user_id'],
            'availability' => ['daytidy_resource_availability', 'id,resource_id,weekday,starts_at,ends_at,capacity,active'],
            'exceptions' => ['daytidy_resource_exceptions', 'id,resource_id,starts_at,ends_at,type,capacity,active'],
        ];
        if (!isset($columns[$collection]) || ($collection !== 'resources' && (!$resource_id || $resource_id < 1)))
            throw new RuntimeException('Invalid configuration collection.');
        [$table, $fields] = $columns[$collection];
        $conditions = [];
        if ($collection !== 'resources') $conditions[] = $this->db->prepare('resource_id=%d', $resource_id);
        else if ($resource_id !== null) $conditions[] = $this->db->prepare('id=%d', $resource_id);
        if ($after > 0) $conditions[] = $this->db->prepare('id>%d', $after);
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $bound = $limit === null ? '' : $this->db->prepare(' LIMIT %d', $limit);
        $rows = $this->db->getResults("SELECT $fields FROM `#__$table`$where ORDER BY id$bound", ARRAY_A);
        if ($this->db->wpdb()->last_error) throw new RuntimeException('Configuration storage unavailable.');
        return $rows;
    }

    /**
     * @param array<string, mixed> $args
     * @return Resource[]
     */
    public function resources(array $args = []): array
    {
        $where = ['1 = 1'];
        $values = [];

        if (array_key_exists('active', $args) && $args['active'] !== null)
        {
            $where[] = '`active` = %d';
            $values[] = (int) ((bool) $args['active']);
        }

        if (isset($args['type']) && trim((string) $args['type']) !== '')
        {
            $where[] = '`type` = %s';
            $values[] = ResourceTypes::normalize((string) $args['type']);
        }

        if (isset($args['scope']) && trim((string) $args['scope']) !== '')
        {
            $where[] = '`scope` = %s';
            $values[] = ResourceScopes::normalize((string) $args['scope']);
        }

        if (isset($args['offering_id']) && absint($args['offering_id']) > 0)
        {
            $where[] = '`offering_id` = %d';
            $values[] = absint($args['offering_id']);
        }

        if (isset($args['owner_user_id']) && absint($args['owner_user_id']) > 0)
        {
            $where[] = '`owner_user_id` = %d';
            $values[] = absint($args['owner_user_id']);
        }

        if (isset($args['wp_user_id']) && absint($args['wp_user_id']) > 0)
        {
            $where[] = '`wp_user_id` = %d';
            $values[] = absint($args['wp_user_id']);
        }

        if (isset($args['search']) && trim((string) $args['search']) !== '')
        {
            $like = '%' . $this->db->escLike((string) $args['search']) . '%';
            $where[] = '(`name` LIKE %s OR `description` LIKE %s)';
            $values[] = $like;
            $values[] = $like;
        }

        if (isset($args['created_month']))
        {
            $created_month = (string) preg_replace('/\D+/', '', (string) $args['created_month']);
            $year = strlen($created_month) === 6 ? (int) substr($created_month, 0, 4) : 0;
            $month = strlen($created_month) === 6 ? (int) substr($created_month, 4, 2) : 0;

            if ($year > 0 && $month >= 1 && $month <= 12)
            {
                $start = new DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, $month));
                $end = $start->modify('+1 month');
                $where[] = '`created_at` >= %s AND `created_at` < %s';
                $values[] = $start->format('Y-m-d H:i:s');
                $values[] = $end->format('Y-m-d H:i:s');
            }
        }

        $limit = isset($args['limit']) ? absint($args['limit']) : 100;
        $offset = max(0, absint($args['offset'] ?? 0));

        $query = "SELECT * FROM `#__daytidy_resources`
            WHERE " . implode(' AND ', $where) . "
            ORDER BY `name` ASC, `id` ASC";

        if ($limit > 0)
        {
            $query .= "
            LIMIT %d OFFSET %d";
            $values[] = $limit;
            $values[] = $offset;
        }

        if (count($values))
        {
            $query = $this->db->prepare($query, $values);
        }

        return $this->mapResources($this->db->getResults($query));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function addAvailability(int $resource_id, array $data): int
    {
        $payload = $this->availabilityPayload($resource_id, $data);
        if (!$payload) return 0;

        $inserted = $this->db->insert(self::AVAILABILITY_TABLE, $payload);

        return $inserted ? $this->db->insertId() : 0;
    }

    /**
     * @param array<int, array<string, mixed>> $windows
     */
    public function replaceAvailability(int $resource_id, array $windows): bool
    {
        if ($resource_id <= 0 || !$this->deleteAvailability($resource_id)) return false;

        foreach ($windows as $window)
        {
            if (!$this->addAvailability($resource_id, $window)) return false;
        }

        return true;
    }

    /**
     * @return AvailabilityWindow[]
     */
    public function availability(int $resource_id, bool $active_only = false): array
    {
        if ($resource_id <= 0) return [];

        $where = '`resource_id` = %d';
        $values = [$resource_id];

        if ($active_only)
        {
            $where .= ' AND `active` = %d';
            $values[] = 1;
        }

        $query = $this->db->prepare(
            "SELECT * FROM `#__daytidy_resource_availability`
            WHERE $where
            ORDER BY FIELD(`weekday`, 'SU', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA'), `starts_at` ASC, `id` ASC",
            $values
        );

        return $this->mapAvailability($this->db->getResults($query));
    }

    public function deleteAvailability(int $resource_id, ?int $id = null): bool
    {
        if ($resource_id <= 0) return false;

        $where = ['resource_id' => $resource_id];
        if ($id !== null) $where['id'] = $id;

        return $this->db->delete(self::AVAILABILITY_TABLE, $where) !== false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function addException(int $resource_id, array $data): int
    {
        $payload = $this->exceptionPayload($resource_id, $data);
        if (!$payload) return 0;

        $inserted = $this->db->insert(self::EXCEPTIONS_TABLE, $payload);

        return $inserted ? $this->db->insertId() : 0;
    }

    /**
     * @param array<int, array<string, mixed>> $exceptions
     */
    public function replaceExceptions(int $resource_id, array $exceptions): bool
    {
        if ($resource_id <= 0 || !$this->deleteException($resource_id)) return false;

        foreach ($exceptions as $exception)
        {
            if (!$this->addException($resource_id, $exception)) return false;
        }

        return true;
    }

    /**
     * @return ExceptionPeriod[]
     */
    public function exceptions(int $resource_id, ?string $starts_at = null, ?string $ends_at = null, bool $active_only = false): array
    {
        if ($resource_id <= 0) return [];

        $where = '`resource_id` = %d';
        $values = [$resource_id];

        if ($starts_at !== null && $ends_at !== null)
        {
            $start = $this->normalizeDateTime($starts_at);
            $end = $this->normalizeDateTime($ends_at);

            if ($start !== '' && $end !== '')
            {
                $where .= ' AND `starts_at` < %s AND `ends_at` > %s';
                $values[] = $end;
                $values[] = $start;
            }
        }

        if ($active_only)
        {
            $where .= ' AND `active` = %d';
            $values[] = 1;
        }

        $query = $this->db->prepare(
            "SELECT * FROM `#__daytidy_resource_exceptions`
            WHERE $where
            ORDER BY `starts_at` ASC, `id` ASC",
            $values
        );

        return $this->mapExceptions($this->db->getResults($query));
    }

    public function deleteException(int $resource_id, ?int $id = null): bool
    {
        if ($resource_id <= 0) return false;

        $where = ['resource_id' => $resource_id];
        if ($id !== null) $where['id'] = $id;

        return $this->db->delete(self::EXCEPTIONS_TABLE, $where) !== false;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function resourcePayload(array $data, bool $insert): array
    {
        $payload = [];

        if ($insert || array_key_exists('name', $data))
        {
            $name = sanitize_text_field((string) ($data['name'] ?? ''));
            if ($name === '') return [];

            $payload['name'] = $name;
        }

        if ($insert || array_key_exists('description', $data))
        {
            $payload['description'] = wp_kses_post((string) ($data['description'] ?? ''));
        }

        if ($insert || array_key_exists('type', $data))
        {
            $payload['type'] = ResourceTypes::normalize((string) ($data['type'] ?? ResourceTypes::GENERIC));
        }

        if ($insert || array_key_exists('scope', $data))
        {
            $scope = ResourceScopes::normalize((string) ($data['scope'] ?? ResourceScopes::GLOBAL));
            if (!ResourceScopes::enabled($scope)) $scope = ResourceScopes::GLOBAL;

            $payload['scope'] = $scope;
            $payload['offering_id'] = $scope === ResourceScopes::OFFERING ? $this->nullableId($data['offering_id'] ?? null) : null;
        }
        else if (array_key_exists('offering_id', $data))
        {
            $payload['offering_id'] = $this->nullableId($data['offering_id'] ?? null);
        }

        if ($insert || array_key_exists('owner_user_id', $data))
        {
            $payload['owner_user_id'] = $this->nullableId($data['owner_user_id'] ?? null);
        }

        if ($insert || array_key_exists('wp_user_id', $data))
        {
            $payload['wp_user_id'] = $this->nullableId($data['wp_user_id'] ?? null);
        }

        if ($insert || array_key_exists('image_id', $data))
        {
            $payload['image_id'] = $this->nullableId($data['image_id'] ?? null);
        }

        if ($insert || array_key_exists('timezone', $data))
        {
            $payload['timezone'] = $this->normalizeTimezone($data['timezone'] ?? null);
        }

        if ($insert || array_key_exists('capacity', $data))
        {
            $payload['capacity'] = max(1, absint($data['capacity'] ?? 1));
        }

        if ($insert || array_key_exists('active', $data))
        {
            $payload['active'] = (int) ((bool) ($data['active'] ?? true));
        }

        if ($insert || array_key_exists('data', $data))
        {
            $payload['data'] = $this->encodeData($data['data'] ?? []);
        }

        if ($insert)
        {
            $payload['created_at'] = current_time('mysql');
        }

        $payload['updated_at'] = current_time('mysql');

        return $payload;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function availabilityPayload(int $resource_id, array $data): array
    {
        if ($resource_id <= 0) return [];

        $start = $this->normalizeTime($data['starts_at'] ?? '');
        $end = $this->normalizeTime($data['ends_at'] ?? '');
        if ($start === '' || $end === '') return [];

        return [
            'resource_id' => $resource_id,
            'weekday' => $this->normalizeWeekday((string) ($data['weekday'] ?? Weekdays::MONDAY)),
            'starts_at' => $start,
            'ends_at' => $end,
            'capacity' => $this->nullableCapacity($data['capacity'] ?? null),
            'active' => (int) ((bool) ($data['active'] ?? true)),
            'data' => $this->encodeData($data['data'] ?? []),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function exceptionPayload(int $resource_id, array $data): array
    {
        if ($resource_id <= 0) return [];

        $start = $this->normalizeDateTime($data['starts_at'] ?? '');
        $end = $this->normalizeDateTime($data['ends_at'] ?? '');
        if ($start === '' || $end === '' || $start >= $end) return [];

        return [
            'resource_id' => $resource_id,
            'starts_at' => $start,
            'ends_at' => $end,
            'type' => ResourceExceptionTypes::normalize((string) ($data['type'] ?? ResourceExceptionTypes::UNAVAILABLE)),
            'reason' => sanitize_text_field((string) ($data['reason'] ?? '')),
            'capacity' => $this->nullableCapacity($data['capacity'] ?? null),
            'active' => (int) ((bool) ($data['active'] ?? true)),
            'data' => $this->encodeData($data['data'] ?? []),
        ];
    }

    /**
     * @param mixed[] $rows
     * @return Resource[]
     */
    private function mapResources(array $rows): array
    {
        $resources = [];
        foreach ($rows as $row)
        {
            if (is_object($row)) $resources[] = Resource::fromRecord($row);
        }

        return $resources;
    }

    /**
     * @param mixed[] $rows
     * @return AvailabilityWindow[]
     */
    private function mapAvailability(array $rows): array
    {
        $availability = [];
        foreach ($rows as $row)
        {
            if (is_object($row)) $availability[] = AvailabilityWindow::fromRecord($row);
        }

        return $availability;
    }

    /**
     * @param mixed[] $rows
     * @return ExceptionPeriod[]
     */
    private function mapExceptions(array $rows): array
    {
        $exceptions = [];
        foreach ($rows as $row)
        {
            if (is_object($row)) $exceptions[] = ExceptionPeriod::fromRecord($row);
        }

        return $exceptions;
    }

    /**
     * @param mixed $value
     */
    private function normalizeTimezone($value): ?string
    {
        $timezone = trim((string) $value);
        if ($timezone === '') return null;

        try
        {
            new DateTimeZone($timezone);
        }
        catch (Exception $e)
        {
            return null;
        }

        return $timezone;
    }

    /**
     * @param mixed $value
     */
    private function normalizeTime($value): string
    {
        if ($value instanceof DateTimeInterface) return $value->format('H:i:s');

        $parts = explode(':', trim((string) $value));
        if (count($parts) < 2 || count($parts) > 3) return '';

        $hour = (int) $parts[0];
        $minute = (int) $parts[1];
        $second = isset($parts[2]) ? (int) $parts[2] : 0;

        if ($hour < 0 || $hour > 23) return '';
        if ($minute < 0 || $minute > 59) return '';
        if ($second < 0 || $second > 59) return '';

        return sprintf('%02d:%02d:%02d', $hour, $minute, $second);
    }

    /**
     * @param mixed $value
     */
    private function normalizeDateTime($value): string
    {
        if ($value instanceof DateTimeInterface) return $value->format('Y-m-d H:i:s');

        $value = trim((string) $value);
        if ($value === '') return '';

        try
        {
            return (new DateTimeImmutable($value))->format('Y-m-d H:i:s');
        }
        catch (Exception $e)
        {
            return '';
        }
    }

    private function normalizeWeekday(string $weekday): string
    {
        $weekday = strtoupper(trim($weekday));

        return array_key_exists($weekday, Weekdays::get()) ? $weekday : Weekdays::MONDAY;
    }

    /**
     * @param mixed $value
     */
    private function nullableId($value): ?int
    {
        if (is_array($value))
        {
            $value = reset($value);
        }

        $id = absint($value);

        return $id > 0 ? $id : null;
    }

    /**
     * @param mixed $value
     */
    private function nullableCapacity($value): ?int
    {
        $capacity = absint($value);

        return $capacity > 0 ? $capacity : null;
    }

    /**
     * @param mixed $data
     */
    private function encodeData($data): ?string
    {
        if (!is_array($data) || !$data) return null;

        $encoded = wp_json_encode($data);

        return $encoded ? $encoded : null;
    }
}
