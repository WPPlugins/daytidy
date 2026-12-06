<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Entities\Offering;
use DayTidy\Modules;
use DayTidy\Modules\Booking\Offering\Handlers\OfferingOptions;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Render\Price;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\Resources\Repository;

final class OptionChanges
{
    private const FIELDS = ['title', 'price', 'count', 'min_buy', 'max_buy', 'seats', 'scheduling'];
    private const SCHEDULING = [
        'duration', 'buffer_before_minutes', 'buffer_after_minutes',
        'resource_selection_mode', 'eligible_resource_ids', 'required_resource_ids', 'capacity_behavior',
    ];

    /**
     * @param array<mixed> $booked
     * @param mixed $input
     * @param array<mixed> $stored
     * @return array<mixed>
     */
    public static function prepare(WriteAccess $actor, Offering $offering, $input, array $stored, array $booked, bool $independent, ?PlanState $state = null, bool $live = false): array
    {
        $options = [];
        foreach ($stored as $row)
        {
            $id = is_array($row) ? filter_var($row['id'] ?? null, FILTER_VALIDATE_INT) : false;
            if (!$id || $id < 1 || isset($options[$id])) Input::invalid('offering.options', ServiceError::INVALID_STATE);
            $options[$id] = $row;
        }

        $nextId = max(array_merge([0], array_keys($options), $booked));
        $seen = [];
        $aliases = [];
        $changes = [];
        $before = [];
        $after = [];
        $handler = new OfferingOptions();
        $pool = new AvailabilityEngine($state);
        $pools = [];
        $poolRevisions = [];

        foreach (Input::list($input, 'offering.options') as $index => $values)
        {
            $path = "offering.options.$index";
            $values = Input::object($values, array_merge(self::FIELDS, ['alias', 'id']), $path);
            $id = null;
            if (array_key_exists('id', $values))
            {
                $id = Input::integer($values['id'], "$path.id", 1);
                if (!isset($options[$id]) || isset($seen[$id])) Input::invalid("$path.id", ServiceError::NOT_FOUND);
                if (array_key_exists('alias', $values)) Input::invalid("$path.alias");
            }
            else
            {
                $alias = Input::alias($values['alias'] ?? null, "$path.alias");
                if (isset($aliases[$alias])) Input::invalid("$path.alias");
                if ($nextId >= 2147483647) Input::invalid("$path.alias", ServiceError::INVALID_STATE);
                $id = ++$nextId;
                $aliases[$alias] = $id;
            }

            $seen[$id] = true;
            $old = $options[$id] ?? null;
            $patch = array_intersect_key($values, array_flip(self::FIELDS));
            if (!$patch) Input::invalid($path);
            if (!$live && $old && in_array($id, $booked, true) && array_diff(array_keys($patch), ['title']))
                Input::invalid($path, 'booking_conflict');

            if ($old && is_array($patch['scheduling'] ?? null)
                && array_intersect(['eligible_resource_ids', 'required_resource_ids'], array_keys($patch['scheduling'])))
                self::assertExistingEligibilityAuthority($actor, $offering, $old, "$path.scheduling.eligible_resource_ids", $state);
            $option = self::normalize($old, $patch, $id, $offering->getCurrency(), $path);
            if ($old && in_array($id, $booked, true)
                && ($old['scheduling']['required_resource_ids'] ?? []) !== ($option['scheduling']['required_resource_ids'] ?? []))
                Input::invalid("$path.scheduling.required_resource_ids", 'booking_conflict');
            if (isset($patch['scheduling']) || !$old)
            {
                $normalized = $handler->get(['options' => [$id => $option]])[$id];
                $option['scheduling'] = array_replace($option['scheduling'], $normalized['scheduling']);
                self::assertEligibility($pool, $actor, $offering, $option, $independent, $path);
                $model = new OfferingOption($offering, $option);
                if ($model->requiresResource())
                {
                    $pools[$id] = array_map(static fn($resource): int => $resource->id(), $pool->resourcesForOption($offering, $model));
                    sort($pools[$id], SORT_NUMERIC);
                    foreach (array_merge($pools[$id], $model->requiredResourceIds()) as $resourceId)
                    {
                        $repository = $state ?? new Repository();
                        $resource = $repository->resource($resourceId);
                        if (!$resource) Input::invalid("$path.scheduling", ServiceError::RESOURCE_NOT_ELIGIBLE);
                        $record = $resource->toArray();
                        unset($record['created_at'], $record['updated_at']);
                        $poolRevisions[$resourceId] = [$record, $repository->configurationRows('availability', $resourceId),
                            $repository->configurationRows('exceptions', $resourceId)];
                    }
                }
            }

            $changes[$id] = $option;
            $before[] = $old ? self::display($old, $actor, $pool, $offering) : null;
            $after[] = self::display($option, $actor, $pool, $offering);
        }

        return ['payload' => array_replace($options, $changes), 'before' => $before, 'after' => $after, 'aliases' => $aliases, 'pools' => $pools, 'pool_revisions' => $poolRevisions];
    }

    /**
     * @param array<mixed>|null $old
     * @param array<mixed> $patch
     * @return array<mixed>
     */
    private static function normalize(?array $old, array $patch, int $id, string $currency, string $path): array
    {
        $option = $old ?? ['id' => $id, 'max_buy' => '', 'min_buy' => 1, 'seats' => 1, 'scheduling' => []];
        if (!$old || array_key_exists('title', $patch)) $option['title'] = Input::name($patch['title'] ?? null, "$path.title");
        if (!$old || array_key_exists('price', $patch))
        {
            $price = $patch['price'] ?? null;
            if (!is_string($price) || !preg_match('/^(?:0|[1-9][0-9]{0,9})(?:\.([0-9]+))?$/D', $price, $parts)
                || strlen($parts[1] ?? '') > Price::decimals($currency))
                Input::invalid("$path.price");
            $option['price'] = Price::value((float) $price, $currency);
        }

        if (!$old || array_key_exists('count', $patch)) $option['count'] = Input::integer($patch['count'] ?? null, "$path.count");
        foreach (['min_buy' => 0, 'seats' => 1] as $key => $minimum)
            if (array_key_exists($key, $patch)) $option[$key] = Input::integer($patch[$key], "$path.$key", $minimum);
        if (array_key_exists('max_buy', $patch))
            $option['max_buy'] = $patch['max_buy'] === null ? '' : Input::integer($patch['max_buy'], "$path.max_buy");
        if (array_intersect(array_keys($patch), ['min_buy', 'max_buy']) && isset($option['max_buy']) && $option['max_buy'] !== ''
            && (int) ($option['min_buy'] ?? 0) > (int) $option['max_buy'])
            Input::invalid("$path.max_buy");

        if (array_key_exists('scheduling', $patch) || !$old)
        {
            $scheduling = array_key_exists('scheduling', $patch)
                ? Input::object($patch['scheduling'], self::SCHEDULING, "$path.scheduling") : [];
            $option['scheduling'] = self::scheduling($option['scheduling'] ?? [], $scheduling, "$path.scheduling");
        }

        return $option;
    }

    /**
     * @param array<mixed> $patch
     * @param mixed $stored
     * @return array<mixed>
     */
    private static function scheduling($stored, array $patch, string $path): array
    {
        if (!is_array($stored)) Input::invalid($path, ServiceError::INVALID_STATE);
        if (array_key_exists('duration', $patch)) $patch['duration'] = Input::duration($patch['duration'], "$path.duration");
        foreach (['buffer_before_minutes', 'buffer_after_minutes'] as $key)
            if (array_key_exists($key, $patch)) $patch[$key] = Input::integer($patch[$key], "$path.$key", 0, 525600);
        if (array_key_exists('resource_selection_mode', $patch))
            $patch['resource_selection_mode'] = Input::choice($patch['resource_selection_mode'], array_keys(ResourceSelectionModes::get()), "$path.resource_selection_mode");
        if (array_key_exists('capacity_behavior', $patch))
            $patch['capacity_behavior'] = Input::choice($patch['capacity_behavior'], array_keys(OptionCapacityBehaviors::get()), "$path.capacity_behavior");
        foreach (['eligible_resource_ids', 'required_resource_ids'] as $field)
        {
            if (!array_key_exists($field, $patch)) continue;
            $ids = [];
            foreach (Input::list($patch[$field], "$path.$field", $field === 'required_resource_ids' ? 4 : 100) as $id)
                $ids[] = Input::integer($id, "$path.$field", 1, PHP_INT_MAX);
            if (count($ids) !== count(array_unique($ids))) Input::invalid("$path.$field");
            sort($ids, SORT_NUMERIC);
            $patch[$field] = $ids;
        }

        return array_replace($stored, $patch);
    }

    /** @param array<mixed> $data */
    private static function assertEligibility(
        AvailabilityEngine $engine,
        WriteAccess $actor,
        Offering $offering,
        array $data,
        bool $independent,
        string $path
    ): void
    {
        $option = new OfferingOption($offering, $data);
        $ids = $option->eligibleResourceIds();
        $required = $option->requiredResourceIds();
        if ($required && (!$independent || !$option->requiresResource() || array_intersect($required, $ids)))
            Input::invalid("$path.scheduling.required_resource_ids", 'unsupported_mode');
        $resources = $engine->requiredResourcesForOption($offering, $option);
        if (count($resources) !== count($required)) Input::invalid("$path.scheduling.required_resource_ids", 'resource_not_eligible');
        foreach ($resources as $resource)
            if (!$actor->resourceAllowed($resource)) Input::invalid("$path.scheduling.required_resource_ids", 'resource_not_eligible');
        if (!$option->requiresResource() && ($ids || $option->capacityBehavior() !== OptionCapacityBehaviors::OPTION_COUNT))
            Input::invalid("$path.scheduling", 'unsupported_mode');
        if ($independent && $option->durationMinutes() < 1) Input::invalid("$path.scheduling.duration");
        if (!$option->requiresResource()) return;
        if (!Modules::enabled('resources/core'))
            Input::invalid("$path.scheduling", ServiceError::FEATURE_UNAVAILABLE);

        $authorized = [];
        $pool = $engine->resourcesForOption($offering, $option);
        foreach ($pool as $resource)
            if ($actor->resourceAllowed($resource)) $authorized[] = $resource->id();

        if (!$authorized || array_diff($ids, $authorized) || (!$ids && count($pool) !== count($authorized)))
            Input::invalid("$path.scheduling.eligible_resource_ids", ServiceError::RESOURCE_NOT_ELIGIBLE);
    }

    /** @param array<mixed> $stored */
    private static function assertExistingEligibilityAuthority(WriteAccess $actor, Offering $offering, array $stored, string $path, ?PlanState $state): void
    {
        $option = new OfferingOption($offering, $stored);
        $ids = $option->eligibleResourceIds();
        if (!$ids && $option->requiresResource() && !$actor->allResources())
            Input::invalid($path, ServiceError::RESOURCE_NOT_ELIGIBLE);

        $repository = $state ?? new Repository();
        foreach (array_unique(array_merge($ids, $option->requiredResourceIds())) as $id)
        {
            $resource = $repository->resource($id);
            if (($resource && !$actor->resourceAllowed($resource)) || (!$resource && !$actor->allResources()))
                Input::invalid($path, ServiceError::RESOURCE_NOT_ELIGIBLE);
        }
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private static function display(array $data, WriteAccess $actor, AvailabilityEngine $engine, Offering $offering): array
    {
        $safe = array_intersect_key($data, array_flip(array_merge(['id'], self::FIELDS)));
        if (!is_array($safe['scheduling'] ?? null))
        {
            unset($safe['scheduling']);
            return $safe;
        }

        $safe['scheduling'] = array_intersect_key($safe['scheduling'], array_flip(self::SCHEDULING));
        if (isset($safe['scheduling']['duration']))
        {
            $safe['scheduling']['duration'] = is_array($safe['scheduling']['duration'])
                ? array_intersect_key($safe['scheduling']['duration'], array_flip(['days', 'hours', 'minutes'])) : null;
        }

        $option = new OfferingOption($offering, $data);
        $visible = [];
        foreach ($engine->resourcesForOption($offering, $option) as $resource)
            if ($actor->resourceAllowed($resource)) $visible[] = $resource->id();
        foreach (['buffer_before_minutes', 'buffer_after_minutes', 'resource_selection_mode', 'capacity_behavior'] as $field)
            if (isset($safe['scheduling'][$field]) && !is_scalar($safe['scheduling'][$field])) $safe['scheduling'][$field] = null;
        if (is_array($safe['scheduling']['duration'] ?? null))
            $safe['scheduling']['duration'] = array_map(static fn($value) => is_scalar($value) ? $value : null, $safe['scheduling']['duration']);
        $safe['scheduling']['eligible_resource_ids'] = array_values(array_intersect($option->eligibleResourceIds(), $visible));
        $safe['scheduling']['required_resource_ids'] = array_values(array_map(static fn($resource): int => $resource->id(),
            array_filter($engine->requiredResourcesForOption($offering, $option), [$actor, 'resourceAllowed'])));
        foreach (['title','price','count','min_buy','max_buy','seats'] as $field)
            if (isset($safe[$field]) && !is_scalar($safe[$field])) $safe[$field] = null;
        return $safe;
    }
}
