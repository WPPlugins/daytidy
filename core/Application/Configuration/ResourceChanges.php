<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationTime;
use DayTidy\Application\ServiceError;
use DayTidy\Calendar\TokenService;
use DayTidy\Capabilities;
use DayTidy\Booking\Records;
use DayTidy\Config;
use DayTidy\Data\ResourceExceptionTypes;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceTypes;
use DayTidy\Data\Weekdays;
use DayTidy\Db;
use DayTidy\Entities\Offering;
use DayTidy\Modules;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\Resources\AvailabilityWindow;
use DayTidy\Resources\ExceptionPeriod;
use DayTidy\Resources\Repository;
use DayTidy\Resources\Resource;
use DateTime;
use DateTimeZone;

final class ResourceChanges
{
    private Db $db;
    private Repository $repository;
    private Transaction $transaction;

    public function __construct(Db $db, Transaction $transaction)
    {
        $this->db = $db;
        $this->repository = new Repository($db);
        $this->transaction = $transaction;
    }

    /** @return array<mixed> */
    public function plan(WriteAccess $actor, Command $command, bool $locked = false, ?PlanState $state = null): array
    {
        $id = $command->id();
        $input = Input::object($command->values(), [
            'name', 'type', 'scope', 'offering_id', 'timezone', 'capacity', 'active', 'availability', 'exceptions',
            'description', 'image_id', 'wp_user_id', 'append_exceptions',
        ], 'resource');
        if (!$input) Input::invalid('resource');
        if (!Modules::enabled('resources/core')) Input::invalid('resource', ServiceError::FEATURE_UNAVAILABLE);
        $old = $id ? $this->repository->resource($id) : null;
        $this->transaction->check();
        if ($id && (!$old || !$actor->resourceAllowed($old))) throw new ServiceError(ServiceError::NOT_FOUND);

        $before = $old ? $this->state($old) : null;
        $after = $this->scalars($input, $before);
        $scopeChange = !$old || $old->scope() !== $after['scope'] || $old->offeringId() !== $after['offering_id'];
        $this->authorize($actor, $old, $after, $scopeChange, $state);
        $linkChanged = ($before['wp_user_id'] ?? null) !== $after['wp_user_id'];
        if ($after['wp_user_id'] !== null && $after['type'] !== ResourceTypes::STAFF
            && ($linkChanged || ($before['type'] ?? null) !== $after['type']))
            Input::invalid('resource.wp_user_id');
        if ($scopeChange && $old && $after['wp_user_id'] !== null && (!$actor->allResources() || !self::canLinkUser()))
            throw new ServiceError(ServiceError::FORBIDDEN);
        if (array_key_exists('wp_user_id', $input))
        {
            if (!$actor->allResources() || !self::canLinkUser()) throw new ServiceError(ServiceError::FORBIDDEN);
            if ($after['wp_user_id'] !== null)
            {
                $user = get_user_by('id', $after['wp_user_id']);
                if ($after['type'] !== ResourceTypes::STAFF || !$user || !is_user_member_of_blog($user->ID)
                    || !user_can($user, Capabilities::MANAGE_OWN_RESOURCES))
                    Input::invalid('resource.wp_user_id');
            }
        }

        $duplicate = ($state ?? $this->repository)->duplicateResourceId($after['name'], $after['scope'], $after['offering_id'], $id ?? 0);
        $this->transaction->check();
        if ($duplicate) Input::invalid('resource.name', 'configuration_conflict');

        foreach (['availability', 'exceptions'] as $collection)
            $after[$collection] = array_key_exists($collection, $input)
                ? $this->rows($input[$collection], $collection, $before[$collection] ?? [])
                : ($before[$collection] ?? []);

        if (array_key_exists('append_exceptions', $input))
        {
            if (!$old || array_key_exists('exceptions', $input)) Input::invalid('resource.append_exceptions');
            $new = $this->rows($input['append_exceptions'], 'exceptions', []);
            if (!$new) Input::invalid('resource.append_exceptions');
            $existing = [];
            foreach ($after['exceptions'] as $row) $existing[$this->exceptionIdentity($row)] = true;
            foreach ($new as $row)
            {
                $identity = $this->exceptionIdentity($row);
                if (isset($existing[$identity])) continue;
                $after['exceptions'][] = $row;
                $existing[$identity] = true;
            }

            if (count($after['exceptions']) > 250) Input::invalid('resource.append_exceptions', 'configuration_too_large');
        }

        $availabilityChange = $scopeChange || array_intersect(array_keys($input), ['capacity', 'active', 'timezone', 'availability', 'exceptions', 'append_exceptions']);
        $relationships = $this->relationships($id, $before, $after, $state);
        $zones = $after['timezone'] ? [$after['timezone']] : array_unique(array_column($relationships, 'timezone'));
        if ($availabilityChange)
        {
            foreach ($after['exceptions'] as $row)
                $this->validateException($row, $zones);
        }

        $allocations = [];
        $referenced = $old && ($scopeChange || $state || !($actor instanceof Actor))
            && $this->hasBookingReference($id, $locked);
        if ($old && $availabilityChange)
        {
            // A scope move can invalidate even historical references. Retirement leaves
            // those references intact and only needs to preserve explicit eligibility and live capacity.
            if ($scopeChange && (in_array(true, array_column($relationships, 'explicit'), true) || $referenced))
                Input::invalid('resource', 'booking_conflict');
            if ($old->active() && !$after['active'] && in_array(true, array_column($relationships, 'required'), true))
                Input::invalid('resource', 'booking_conflict');
            $allocations = $this->allocations($id, $locked);
            $this->checkAllocations($id, $after, $allocations);
        }

        $affected = $availabilityChange ? array_values(array_unique(array_merge(array_keys($relationships),
            array_map('intval', array_column($allocations, 'offering_id'))))) : [];
        if ($availabilityChange) $actor->assertResourceEffects($before, $after, $affected);
        $live = $availabilityChange && ($allocations || ((($before['active'] ?? false) || $after['active'])
            && array_intersect(['publish', 'future'], array_column($relationships, 'status'))));

        $warnings = $availabilityChange ? ['bookability_changed'] : [];
        if ($linkChanged) $warnings[] = 'resource_calendar_access_changes';
        if ($linkChanged && ($before['wp_user_id'] ?? null) !== null) $warnings[] = 'resource_calendar_feed_rotates';
        if ($old && $old->capacity() !== $after['capacity']) $warnings[] = 'capacity_changed';
        $published = [];
        foreach ($relationships as $offeringId => $relation)
        {
            if ($relation['status'] === 'publish' && $actor->offeringAllowed($offeringId))
                $published[] = $offeringId;
        }

        if ($published) $warnings[] = 'published_offerings_affected';

        return [
            'before' => $this->safeState($before, $actor), 'after' => $this->safeState($after, $actor),
            'payload' => $after, 'warnings' => $warnings, 'published' => $published,
            'relationships' => $affected, 'live' => $live,
            'rotate_calendar_feed' => $linkChanged && ($before['wp_user_id'] ?? null) !== null, 'has_allocations' => $referenced || (bool) $allocations,
            'dependencies' => [$after, $relationships, $allocations, $referenced, $old ? $old->ownerUserId() : null],
        ];
    }

    /** @param array<mixed> $plan */
    public function save(WriteAccess $actor, Command $command, array $plan): int
    {
        $actor->assertConfigurationRead();
        $id = $command->id();
        $data = array_diff_key($plan['payload'], array_flip(['availability', 'exceptions']));
        $changed = $command->values();
        if ($id)
        {
            $data = array_intersect_key($data, $changed);
            if (isset($data['scope']) || array_key_exists('offering_id', $data))
            {
                $data['scope'] = $plan['payload']['scope'];
                $data['offering_id'] = $plan['payload']['offering_id'];
            }

            if ($data && !$this->repository->updateResource($id, $data))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }
        else
        {
            $parent = $data['offering_id'] ? get_post($data['offering_id']) : null;
            $data['owner_user_id'] = $parent ? (int) $parent->post_author : $actor->userId();
            $id = $this->repository->createResource($data);
            if (!$id) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }

        if ($plan['rotate_calendar_feed'] && !(new TokenService())->regenerate(TokenService::SCOPE_RESOURCE, $id))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        foreach (['availability', 'exceptions'] as $collection)
        {
            if (!array_key_exists($collection, $changed)
                && !($collection === 'exceptions' && array_key_exists('append_exceptions', $changed))) continue;
            $rows = $this->preserveRowMetadata($id, $collection, $plan['payload'][$collection]);
            $saved = $collection === 'availability' ? $this->repository->replaceAvailability($id, $rows)
                : $this->repository->replaceExceptions($id, $rows);
            if (!$saved) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }

        return $id;
    }

    /** @return array<mixed> */
    public function savedState(int $id, WriteAccess $actor): array
    {
        $resource = $this->repository->resource($id);
        $this->transaction->check();
        if (!$resource || !$actor->resourceAllowed($resource)) throw new ServiceError(ServiceError::FORBIDDEN);
        return $this->safeState($this->state($resource), $actor);
    }

    /**
     * @param array<mixed>|null $state
     * @return array<mixed>|null
     */
    private function safeState(?array $state, WriteAccess $actor): ?array
    {
        if ($state && $state['offering_id'] !== null && !$actor->offeringAllowed($state['offering_id']))
            $state['offering_id'] = null;
        if ($state && (!$actor->allResources() || !self::canLinkUser())) unset($state['wp_user_id']);
        return $state;
    }

    public static function canLinkUser(): bool
    {
        return current_user_can('manage_options') && current_user_can('edit_users');
    }

    /**
     * @param array<mixed>|null $before
     * @param array<mixed> $input
     * @return array<mixed>
     */
    private function scalars(array $input, ?array $before): array
    {
        $values = array_replace([
            'name' => null, 'scope' => ResourceScopes::GLOBAL, 'type' => ResourceTypes::GENERIC,
            'offering_id' => null, 'timezone' => null, 'capacity' => 1, 'active' => true,
            'description' => '', 'image_id' => null, 'wp_user_id' => null,
        ], $before ?? [], $input);
        $scope = Input::choice($values['scope'], array_keys(ResourceScopes::all()), 'resource.scope');
        if (!ResourceScopes::enabled($scope)) Input::invalid('resource.scope', ServiceError::FEATURE_UNAVAILABLE);
        $parent = $values['offering_id'];
        if ($scope === ResourceScopes::OFFERING) $parent = Input::integer($parent, 'resource.offering_id', 1, PHP_INT_MAX);
        if ($scope === ResourceScopes::GLOBAL && $parent !== null) Input::invalid('resource.offering_id');
        $zone = $values['timezone'];
        if ($zone !== null && (!is_string($zone) || ConfigurationTime::timezone($zone)['configured'] === null))
            Input::invalid('resource.timezone');
        $description = $values['description'];
        if (array_key_exists('description', $input))
        {
            if (!is_string($description) || strlen($description) > 2000) Input::invalid('resource.description');
            $description = sanitize_textarea_field($description);
        }

        foreach (['image_id', 'wp_user_id'] as $field)
            if (array_key_exists($field, $input) && $input[$field] !== null)
                $values[$field] = Input::referenceId($input[$field], "resource.$field");
        if (array_key_exists('image_id', $input) && $values['image_id'] !== null)
        {
            if (!current_user_can('upload_files')) throw new ServiceError(ServiceError::FORBIDDEN);
            OfferingDetails::image($values['image_id']);
        }

        return [
            'description' => $description, 'image_id' => $values['image_id'], 'wp_user_id' => $values['wp_user_id'],
            'name' => Input::name($values['name'], 'resource.name'),
            'scope' => $scope, 'offering_id' => $parent, 'timezone' => $zone,
            'type' => Input::choice($values['type'], array_keys(ResourceTypes::get()), 'resource.type'),
            'capacity' => Input::integer($values['capacity'], 'resource.capacity', 1),
            'active' => Input::boolean($values['active'], 'resource.active'),
        ];
    }

    /** @param array<mixed> $after */
    private function authorize(WriteAccess $actor, ?Resource $old, array $after, bool $scopeChange, ?PlanState $state): void
    {
        if ($after['scope'] === ResourceScopes::OFFERING)
        {
            $parent = $state && $state->offering($after['offering_id']) ? (object) ['post_type' => OfferingPost::PT, 'post_status' => 'draft']
                : get_post($after['offering_id']);
            if (!$parent || $parent->post_type !== OfferingPost::PT
                || !in_array($parent->post_status, ['draft', 'publish', 'private', 'pending', 'future'], true)
                || ($scopeChange && !$actor->groupAllowed($after['offering_id'])))
                throw new ServiceError(ServiceError::NOT_FOUND);
        }

        if ($scopeChange && ($after['scope'] === ResourceScopes::GLOBAL || ($old && $old->scope() === ResourceScopes::GLOBAL))
            && !($old ? $actor->allResources() : $actor->globalResourceCreateAllowed()))
            throw new ServiceError(ServiceError::FORBIDDEN);
        if ($scopeChange && $old && $old->scope() === ResourceScopes::OFFERING && !$actor->groupAllowed((int) $old->offeringId()))
            throw new ServiceError(ServiceError::FORBIDDEN);
    }

    /** @return array<mixed> */
    private function state(Resource $resource): array
    {
        $id = $resource->id();
        return [
            'description' => $resource->description(), 'image_id' => $resource->imageId(), 'wp_user_id' => $resource->wpUserId(),
            'name' => $resource->name(), 'type' => $resource->type(), 'scope' => $resource->scope(),
            'offering_id' => $resource->offeringId(), 'timezone' => $resource->timezone(),
            'capacity' => $resource->capacity(), 'active' => $resource->active(),
            'availability' => $this->storedRows('availability', $id), 'exceptions' => $this->storedRows('exceptions', $id),
        ];
    }

    /** @return array<mixed> */
    private function storedRows(string $collection, int $id): array
    {
        return array_map(static function (array $row): array
        {
            unset($row['resource_id']);
            $row['id'] = (int) $row['id'];
            $row['capacity'] = $row['capacity'] === null ? null : (int) $row['capacity'];
            $row['active'] = (bool) $row['active'];
            return $row;
        }, $this->repository->configurationRows($collection, $id));
    }

    /**
     * @param mixed $input
     * @param array<mixed> $stored
     * @return array<mixed>
     */
    private function rows($input, string $collection, array $stored): array
    {
        $path = "resource.$collection";
        $weekly = $collection === 'availability';
        $key = $weekly ? 'weekday' : 'type';
        $choices = $weekly ? array_keys(Weekdays::get()) : array_keys(ResourceExceptionTypes::get());
        $previous = array_column($stored, null, 'id');
        $ids = [];
        $rows = [];
        foreach (Input::list($input, $path) as $index => $row)
        {
            $item = "$path.$index";
            $row = Input::object($row, ['id', $key, 'starts_at', 'ends_at', 'active', 'capacity'], $item);
            $next = [];
            if (array_key_exists('id', $row))
            {
                $id = Input::integer($row['id'], "$item.id", 1);
                if (!isset($previous[$id]) || isset($ids[$id])) Input::invalid("$item.id", ServiceError::NOT_FOUND);
                $ids[$id] = true;
                $next['id'] = $id;
            }

            $next[$key] = Input::choice($row[$key] ?? null, $choices, "$item.$key");
            foreach (['starts_at', 'ends_at'] as $endpoint)
                $next[$endpoint] = $weekly ? Input::clock($row[$endpoint] ?? null, "$item.$endpoint")
                    : Input::local($row[$endpoint] ?? null, 'UTC', "$item.$endpoint")['local'];
            $next['active'] = array_key_exists('active', $row) ? Input::boolean($row['active'], "$item.active") : true;
            $next['capacity'] = isset($row['capacity']) ? Input::integer($row['capacity'], "$item.capacity", 1) : null;
            $rows[] = $next;
        }

        return $rows;
    }

    /** @param array<mixed> $row */
    private function exceptionIdentity(array $row): string
    {
        return serialize([$row['type'], $row['starts_at'], $row['ends_at'], $row['active'], $row['capacity']]);
    }

    /**
     * @param array<mixed> $rows
     * @return array<mixed>
     */
    private function preserveRowMetadata(int $id, string $collection, array $rows): array
    {
        $models = $collection === 'availability' ? $this->repository->availability($id) : $this->repository->exceptions($id);
        $this->transaction->check();
        $existing = [];
        foreach ($models as $model) $existing[$model->id()] = $model;
        foreach ($rows as &$row)
        {
            $model = $existing[$row['id'] ?? 0] ?? null;
            if (!$model) continue;
            $row['data'] = $model->data();
            if ($model instanceof ExceptionPeriod) $row['reason'] = $model->reason();
        }

        unset($row);
        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<mixed> $zones
     */
    private function validateException(array $row, array $zones): void
    {
        if (!$zones) Input::invalid('resource.exceptions.timezone');
        foreach ($zones as $zone)
        {
            $start = Input::local($row['starts_at'], $zone, 'resource.exceptions.starts_at');
            $end = Input::local($row['ends_at'], $zone, 'resource.exceptions.ends_at');
            if ($start['utc'] >= $end['utc']) Input::invalid('resource.exceptions.ends_at');
        }
    }

    /**
     * @param array<mixed> $after
     * @param array<mixed>|null $before
     * @return array<mixed>
     */
    private function relationships(?int $id, ?array $before, array $after, ?PlanState $state): array
    {
        $targets = array_values(array_unique(array_filter([$before['offering_id'] ?? null, $after['offering_id']])));
        $global = $after['scope'] === ResourceScopes::GLOBAL || ($before['scope'] ?? null) === ResourceScopes::GLOBAL;
        $posts = $this->db->getResults($this->db->prepare(
            "SELECT ID,post_status FROM `#__posts` WHERE post_type=%s AND post_status IN ('draft','publish','private','pending','future') ORDER BY ID",
            OfferingPost::PT
        ), ARRAY_A);
        $this->transaction->check();
        if ($state) $posts = array_merge($posts, $state->draftPosts());
        $related = [];
        foreach ($posts as $post)
        {
            $offeringId = (int) $post['ID'];
            $inPool = $global || in_array($offeringId, $targets, true);
            $offering = ($state ? $state->offering($offeringId) : null) ?? new Offering($offeringId, Config::general());
            $options = $offering->getOptions()->all();
            $this->transaction->check();
            $explicit = false;
            $required = false;
            $eligible = in_array($offeringId, $targets, true);
            foreach ($options as $option)
            {
                $ids = $option->eligibleResourceIds();
                $linked = $id !== null && (in_array($id, $ids, true) || in_array($id, $option->requiredResourceIds(), true));
                $explicit = $explicit || $linked;
                $required = $required || ($linked && $option->requiresResource());
                if ($inPool && $option->requiresResource() && !$ids) $eligible = true;
            }

            if (!$eligible && !$explicit) continue;
            $related[$offeringId] = [
                'status' => $post['post_status'], 'explicit' => $explicit, 'required' => $required,
                'timezone' => $offering->getTimeZone()->getName(),
            ];
        }

        return $related;
    }

    private function hasBookingReference(int $id, bool $locked): bool
    {
        $booking = $this->db->getVar($this->db->prepare(
            'SELECT l.id FROM #__daytidy_booking_lines l LEFT JOIN #__daytidy_booking_resources a
             ON a.line_id=l.id AND a.resource_id=%d WHERE l.resource_id=%d OR a.line_id IS NOT NULL LIMIT 1'
                . ($locked ? ' FOR UPDATE' : ''), $id, $id
        ));
        $this->transaction->check();
        return $booking !== null;
    }

    /** @return array<mixed> */
    private function allocations(int $id, bool $locked): array
    {
        $active = Records::ACTIVE_CAPACITY;
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT l.offering_id,l.option_id,IF(a.line_id IS NULL,l.resource_units,1) AS resource_units,
                l.session_starts_at,l.session_ends_at,l.appointment_id IS NOT NULL AS appointment,
                a.line_id IS NOT NULL AS supplemental
             FROM #__daytidy_booking_lines l LEFT JOIN #__daytidy_booking_resources a
             ON a.line_id=l.id AND a.resource_id=%d
             WHERE (l.resource_id=%d OR a.line_id IS NOT NULL) AND $active AND l.session_ends_at > UTC_TIMESTAMP()
             ORDER BY l.session_starts_at,l.id" . ($locked ? ' FOR UPDATE' : ''), $id, $id
        ), ARRAY_A);
        $this->transaction->check();
        return $rows;
    }

    /**
     * @param array<mixed> $after
     * @param array<mixed> $allocations
     */
    private function checkAllocations(int $id, array $after, array $allocations): void
    {
        if (!$allocations) return;
        if (!$after['active']) Input::invalid('resource', 'booking_conflict');

        $resource = new Resource($after);
        $windows = array_map(static fn(array $row): AvailabilityWindow => new AvailabilityWindow($row), $after['availability']);
        $exceptions = array_map(static fn(array $row): ExceptionPeriod => new ExceptionPeriod($row), $after['exceptions']);
        $utc = new DateTimeZone('UTC');
        $offerings = [];
        $timezones = [];
        $eligibleOptions = [];
        $intervals = [];
        foreach ($allocations as $allocation)
        {
            $offeringId = (int) $allocation['offering_id'];
            $optionId = (int) $allocation['option_id'];
            $supplemental = (bool) $allocation['supplemental'];
            if (!isset($timezones[$offeringId]))
            {
                if (get_post_type($offeringId) !== OfferingPost::PT) Input::invalid('resource', 'booking_conflict');
                $offerings[$offeringId] = new Offering($offeringId, Config::general());
                $timezones[$offeringId] = $after['timezone'] ? new DateTimeZone($after['timezone']) : $offerings[$offeringId]->getTimeZone();
            }

            if (!isset($eligibleOptions[$offeringId][$optionId][$supplemental]))
            {
                $option = $offerings[$offeringId]->getOptions()->get($optionId);
                if (!$option || !$option->requiresResource()
                    || ($after['scope'] === ResourceScopes::OFFERING && $after['offering_id'] !== $offeringId))
                    Input::invalid('resource', 'booking_conflict');
                $eligible = $option->eligibleResourceIds();
                $required = $option->requiredResourceIds();
                $matches = $supplemental ? in_array($id, $required, true)
                    : !in_array($id, $required, true) && (!$eligible || in_array($id, $eligible, true));
                if (!$matches) Input::invalid('resource', 'booking_conflict');
                $eligibleOptions[$offeringId][$optionId][$supplemental] = true;
            }

            $from = $allocation['session_starts_at'];
            $until = $allocation['session_ends_at'];
            $units = (int) $allocation['resource_units'];
            if ($from >= $until || $units < 1 || ConfigurationTime::local($from, 'UTC')['status'] !== 'valid'
                || ConfigurationTime::local($until, 'UTC')['status'] !== 'valid')
                Input::invalid('resource', 'booking_conflict');

            $intervals[] = [
                (new DateTime($from, $utc))->getTimestamp(), (new DateTime($until, $utc))->getTimestamp(),
                $units, $timezones[$offeringId], (bool) $allocation['appointment'],
            ];
        }

        $engine = new AvailabilityEngine($this->repository, $this->db);
        if (!$engine->preservesAllocatedCapacity($resource, $windows, $exceptions, $intervals))
            Input::invalid('resource', 'booking_conflict');
    }
}
