<?php
namespace DayTidy\Resources;

use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;

use DayTidy\Capabilities;
use DayTidy\Data\ResourceExceptionTypes;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceTypes;
use DayTidy\Data\Weekdays;
use DayTidy\Posts\Offering;
use DateTimeZone;

class OfferingResourceManager
{
    private Repository $repository;

    public function __construct(?Repository $repository = null)
    {
        $this->repository = $repository ?: new Repository();
    }

    public function enabled(): bool
    {
        return ResourceScopes::enabled(ResourceScopes::OFFERING);
    }

    /**
     * @return Resource[]
     */
    public function resources(int $offering_id): array
    {
        if (!$this->enabled() || $offering_id <= 0) return [];

        if (!$this->canManageAllResources($offering_id))
        {
            $user_id = get_current_user_id();
            if ($user_id <= 0 || !$this->canManageOffering($offering_id)) return [];

            return $this->repository->resources([
                'scope' => ResourceScopes::OFFERING,
                'offering_id' => $offering_id,
                'owner_user_id' => $user_id,
                'limit' => 0,
            ]);
        }

        return $this->repository->resources([
            'scope' => ResourceScopes::OFFERING,
            'offering_id' => $offering_id,
            'limit' => 0,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function manageableOfferings(): array
    {
        if (!$this->enabled() || !get_current_user_id()) return [];

        $offering_ids = $this->manageableOfferingIds();
        $offerings = [];

        foreach ($offering_ids as $offering_id)
        {
            if (!$this->canManageOffering($offering_id)) continue;

            $title = get_the_title($offering_id);
            // translators: Placeholder values.
            $offerings[$offering_id] = $title !== '' ? $title : sprintf(esc_html__('Offering #%d', 'daytidy'), $offering_id);
        }

        return $offerings;
    }

    public function canManageOffering(int $offering_id): bool
    {
        $user_id = get_current_user_id();
        if (!$this->enabled() || $offering_id <= 0 || $user_id <= 0) return false;

        if ($this->canManageAllResources($offering_id)) return true;

        $owned_resources = $this->repository->resources([
            'scope' => ResourceScopes::OFFERING,
            'offering_id' => $offering_id,
            'owner_user_id' => $user_id,
            'limit' => 1,
        ]);

        if (count($owned_resources) && Capabilities::canManageOwnResources()) return true;

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(int $offering_id, bool $include_draft_resource = false): array
    {
        $resources = $this->resources($offering_id);
        $rows = $this->resourceRows($offering_id, $resources);

        if ($include_draft_resource && $offering_id === 0 && get_current_user_id()
            && Capabilities::canCreateOffering()
            && (Capabilities::canManageAllResources() || Capabilities::canManageOwnResources()))
        {
            $rows[] = $this->blankResourceRow(0, count($rows));
        }

        return [
            'resource_rows' => $rows,
            'types' => ResourceTypes::get(),
            'exception_types' => ResourceExceptionTypes::get(),
            'weekdays' => Weekdays::get(),
            'timezones' => DateTimeZone::listIdentifiers(),
            'site_timezone' => wp_timezone_string(),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function save(int $offering_id, array $rows): bool
    {
        if (!$this->enabled() || $offering_id <= 0) return false;
        if (!$this->canManageOffering($offering_id)) return false;

        try
        {
            return (new WriteLock())->run(fn(): bool => $this->saveRows($offering_id, $rows));
        }
        catch (ServiceError $error) { return false; }
    }

    /** @param array<mixed> $rows */
    private function saveRows(int $offering_id, array $rows): bool
    {
        return $this->repository->saveResourceBatch(function() use ($offering_id, $rows): bool
        {
            $owner_user_id = $this->ownerUserId($offering_id);
            $can_manage_all = $this->canManageAllResources($offering_id);
            $deletions = [];
            $saves = [];
            $effective_rows = [];

            foreach ($rows as $row)
            {
                if (!is_array($row)) continue;

                $resource_id = absint($row['id'] ?? 0);
                $resource = $resource_id > 0 ? $this->repository->resource($resource_id) : null;

                if ($resource_id > 0 && !$this->canManageResource($resource, $offering_id, $can_manage_all)) continue;
                if ($resource_id <= 0 && !$can_manage_all) continue;

                if (!empty($row['_delete']))
                {
                    if ($resource_id > 0) $deletions[] = $resource_id;
                    $effective_rows[] = $row;
                    continue;
                }

                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') continue;
                if ($this->hasIncompleteScheduleRows($row)) return false;

                $saves[] = [$resource_id, $resource, $row, $name];
                $effective_rows[] = $row;
            }

            if ($this->hasDuplicateNames($offering_id, $effective_rows)) return false;

            foreach ($deletions as $resource_id)
            {
                if (!$this->repository->deleteResource($resource_id)) return false;
            }

            foreach ($saves as [$resource_id, $resource, $row, $name])
            {
                $payload = [
                    'name' => $name,
                    'description' => $row['description'] ?? '',
                    'type' => $row['type'] ?? ResourceTypes::GENERIC,
                    'scope' => ResourceScopes::OFFERING,
                    'offering_id' => $offering_id,
                    'owner_user_id' => $can_manage_all ? ($row['owner_user_id'] ?? $owner_user_id) : $resource->ownerUserId(),
                    'wp_user_id' => $row['wp_user_id'] ?? null,
                    'image_id' => $row['image_id'] ?? null,
                    'timezone' => $row['timezone'] ?? null,
                    'capacity' => $row['capacity'] ?? 1,
                    'active' => !empty($row['active']),
                ];

                if ($resource_id > 0) $saved = $this->repository->updateResource($resource_id, $payload);
                else
                {
                    $resource_id = $this->repository->createResource($payload);
                    $saved = $resource_id > 0;
                }

                if (!$saved || $resource_id <= 0) return false;
                if (!$this->repository->replaceAvailability($resource_id, $this->postedAvailability($row))) return false;
                if (!$this->repository->replaceExceptions($resource_id, $this->postedExceptions($row))) return false;
            }

            return true;
        });
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function hasDuplicateNames(int $offering_id, array $rows): bool
    {
        $names = [];

        if ($offering_id > 0)
        {
            foreach ($this->repository->resources([
                'scope' => ResourceScopes::OFFERING,
                'offering_id' => $offering_id,
                'limit' => 0,
            ]) as $resource)
            {
                $names[$resource->id()] = $resource->name();
            }
        }

        foreach ($rows as $index => $row)
        {
            if (!is_array($row)) continue;

            $resource_id = absint($row['id'] ?? 0);
            if (!empty($row['_delete']))
            {
                if ($resource_id > 0) unset($names[$resource_id]);
                continue;
            }

            $name = trim(sanitize_text_field((string) ($row['name'] ?? '')));
            if ($name === '') continue;

            $names[$resource_id > 0 ? $resource_id : 'new_' . $index] = $name;
        }

        return $this->repository->hasDuplicateResourceNames(array_values($names));
    }

    /**
     * @param Resource[] $resources
     * @return array<int, array<string, mixed>>
     */
    private function resourceRows(int $offering_id, array $resources): array
    {
        $rows = [];

        foreach ($resources as $resource)
        {
            $rows[] = $this->resourceRow($resource);
        }

        if ($this->canManageAllResources($offering_id))
        {
            $rows[] = $this->blankResourceRow($offering_id, count($rows));
        }

        return $rows;
    }

    /**
     * @return int[]
     */
    private function manageableOfferingIds(): array
    {
        $query = [
            'post_type' => Offering::PT,
            'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'fields' => 'ids',
        ];

        if (!Capabilities::canManageAllOfferings() && !Capabilities::canManageAllResources()) $query['author'] = get_current_user_id();

        $ids = array_map('absint', get_posts($query));

        if (!Capabilities::canManageAllOfferings() && !Capabilities::canManageAllResources())
        {
            foreach ($this->repository->resources([
                'scope' => ResourceScopes::OFFERING,
                'owner_user_id' => get_current_user_id(),
                'limit' => 0,
            ]) as $resource)
            {
                $offering_id = $resource->offeringId();
                if ($offering_id) $ids[] = $offering_id;
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));

        sort($ids);

        return $ids;
    }

    /**
     * @return array<string, mixed>
     */
    private function resourceRow(Resource $resource): array
    {
        return [
            'id' => $resource->id(),
            'name' => $resource->name(),
            'description' => $resource->description(),
            'type' => $resource->type(),
            'capacity' => $resource->capacity(),
            'active' => $resource->active(),
            'owner_user_id' => $resource->ownerUserId(),
            'wp_user_id' => $resource->wpUserId(),
            'image_id' => $resource->imageId(),
            'timezone' => $resource->timezone(),
            'availability' => $this->availabilityRows(
                $this->repository->availability($resource->id())
            ),
            'exceptions' => $this->exceptionRows(
                $this->repository->exceptions($resource->id())
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function blankResourceRow(int $offering_id, int $index): array
    {
        return [
            'id' => 0,
            'name' => '',
            'description' => '',
            'type' => ResourceTypes::GENERIC,
            'capacity' => 1,
            'active' => true,
            'owner_user_id' => $offering_id > 0 ? $this->ownerUserId($offering_id) : get_current_user_id(),
            'wp_user_id' => null,
            'image_id' => null,
            'timezone' => null,
            'availability' => $this->availabilityRows([]),
            'exceptions' => $this->exceptionRows([]),
            'new' => true,
            'index' => $index,
        ];
    }

    /**
     * @param AvailabilityWindow[] $availability
     * @return array<int, array<string, mixed>>
     */
    private function availabilityRows(array $availability): array
    {
        $rows = [];

        foreach (array_keys(Weekdays::get()) as $weekday)
        {
            $rows[$weekday] = [
                'weekday' => $weekday,
                'starts_at' => '',
                'ends_at' => '',
                'capacity' => null,
                'active' => true,
            ];
        }

        foreach ($availability as $window)
        {
            $row = $window->toArray();
            $weekday = $row['weekday'] ?? '';
            if (!isset($rows[$weekday])) continue;

            $row['starts_at'] = substr($row['starts_at'], 0, 5);
            $row['ends_at'] = substr($row['ends_at'], 0, 5);

            $rows[$weekday] = $row;
        }

        return array_values($rows);
    }

    /**
     * @param ExceptionPeriod[] $exceptions
     * @return array<int, array<string, mixed>>
     */
    private function exceptionRows(array $exceptions): array
    {
        $rows = array_map(function (ExceptionPeriod $exception)
        {
            $row = $exception->toArray();
            $row['starts_at'] = $this->datetimeLocal($row['starts_at']);
            $row['ends_at'] = $this->datetimeLocal($row['ends_at']);

            return $row;
        }, $exceptions);

        for ($i = 0; $i < 2; $i++)
        {
            $rows[] = [
                'starts_at' => '',
                'ends_at' => '',
                'type' => ResourceExceptionTypes::UNAVAILABLE,
                'reason' => '',
                'capacity' => null,
                'active' => true,
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<int, array<string, mixed>>
     */
    private function postedAvailability(array $row): array
    {
        $availability = [];
        $rows = isset($row['availability']) && is_array($row['availability']) ? $row['availability'] : [];

        foreach ($rows as $availability_row)
        {
            if (!is_array($availability_row)) continue;
            if ($this->scheduleRowUnused($availability_row, false)) continue;

            $starts_at = trim((string) ($availability_row['starts_at'] ?? ''));
            $ends_at = trim((string) ($availability_row['ends_at'] ?? ''));

            $availability[] = [
                'weekday' => $availability_row['weekday'] ?? Weekdays::MONDAY,
                'starts_at' => $starts_at,
                'ends_at' => $ends_at,
                'capacity' => $availability_row['capacity'] ?? null,
                'active' => !empty($availability_row['active']),
            ];
        }

        return $availability;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<int, array<string, mixed>>
     */
    private function postedExceptions(array $row): array
    {
        $exceptions = [];
        $rows = isset($row['exceptions']) && is_array($row['exceptions']) ? $row['exceptions'] : [];

        foreach ($rows as $exception_row)
        {
            if (!is_array($exception_row)) continue;
            if ($this->scheduleRowUnused($exception_row, true)) continue;

            $starts_at = trim((string) ($exception_row['starts_at'] ?? ''));
            $ends_at = trim((string) ($exception_row['ends_at'] ?? ''));

            $exceptions[] = [
                'starts_at' => $starts_at,
                'ends_at' => $ends_at,
                'type' => $exception_row['type'] ?? ResourceExceptionTypes::UNAVAILABLE,
                'reason' => $exception_row['reason'] ?? '',
                'capacity' => $exception_row['capacity'] ?? null,
                'active' => !empty($exception_row['active']),
            ];
        }

        return $exceptions;
    }

    /** @param array<string, mixed> $row */
    private function hasIncompleteScheduleRows(array $row): bool
    {
        foreach (['availability' => false, 'exceptions' => true] as $key => $exception)
        {
            if (!isset($row[$key]) || !is_array($row[$key])) continue;

            foreach ($row[$key] as $schedule_row)
            {
                if (!is_array($schedule_row) || $this->scheduleRowUnused($schedule_row, $exception)) continue;

                if (trim((string) ($schedule_row['starts_at'] ?? '')) === ''
                    || trim((string) ($schedule_row['ends_at'] ?? '')) === '') return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $row */
    private function scheduleRowUnused(array $row, bool $exception): bool
    {
        if (trim((string) ($row['starts_at'] ?? '')) !== ''
            || trim((string) ($row['ends_at'] ?? '')) !== ''
            || trim((string) ($row['capacity'] ?? '')) !== ''
            || (array_key_exists('active', $row) && empty($row['active']))) return false;

        return !$exception || (
            ($row['type'] ?? ResourceExceptionTypes::UNAVAILABLE) === ResourceExceptionTypes::UNAVAILABLE
            && trim((string) ($row['reason'] ?? '')) === ''
        );
    }

    private function canManageAllResources(int $offering_id): bool
    {
        return $this->userCanManageAllResources(get_current_user_id(), $offering_id);
    }

    public function userCanManageAllResources(int $user_id, int $offering_id): bool
    {
        if (!$this->enabled() || $offering_id <= 0 || $user_id <= 0) return false;

        $post = get_post($offering_id);
        if (!$post || $post->post_type !== Offering::PT) return false;

        if (user_can($user_id, Capabilities::MANAGE_RESOURCES)) return true;

        if (absint($post->post_author) === $user_id && user_can($user_id, Capabilities::MANAGE_OWN_RESOURCES)) return true;

        $allowed = (bool) apply_filters(
            'DayTidy/F__DayTidy/Resources/OfferingResourceManager__canManageOffering/status',
            false,
            $offering_id,
            $user_id
        );

        return (bool) apply_filters(
            'DayTidy/F__DayTidy/Resources/OfferingResourceManager__canManageAllResources/status',
            $allowed,
            $offering_id,
            $user_id
        );
    }

    private function canManageResource(?Resource $resource, int $offering_id, bool $can_manage_all): bool
    {
        if (!$this->ownsResource($resource, $offering_id)) return false;
        if ($can_manage_all) return true;

        return Capabilities::canManageOwnResources() && $resource->ownerUserId() === get_current_user_id();
    }

    private function ownsResource(?Resource $resource, int $offering_id): bool
    {
        return $resource !== null
            && $resource->scope() === ResourceScopes::OFFERING
            && $resource->offeringId() === $offering_id;
    }

    private function ownerUserId(int $offering_id): int
    {
        $post = $offering_id > 0 ? get_post($offering_id) : null;
        $author_id = $post ? absint($post->post_author) : 0;

        return $author_id > 0 ? $author_id : get_current_user_id();
    }

    private function datetimeLocal(string $value): string
    {
        $value = trim($value);
        if ($value === '') return '';

        return str_replace(' ', 'T', substr($value, 0, 16));
    }
}
