<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationProjection;
use DayTidy\Data\ResourceScopes;
use DayTidy\Db;
use DayTidy\Resources\Repository;
use DayTidy\Resources\Resource;

/** In-memory overlay of earlier changes for the canonical option and resource validators. */
final class PlanState extends Repository
{
    private Db $database;
    /** @var array<mixed> */
    private array $drafts = [];
    /** @var array<mixed> */
    private array $resources = [];
    /** @var array<mixed> */
    private array $windows = [];

    public function __construct(Db $db)
    {
        parent::__construct($db);
        $this->database = $db;
    }

    /** @param array<mixed> $payload */
    public function addDraft(int $id, array $payload): void
    {
        $this->drafts[$id] = $payload;
    }

    public function offering(?int $id): ?PlannedOffering
    {
        return isset($this->drafts[$id]) ? new PlannedOffering($id, $this->drafts[$id]) : null;
    }

    public function projection(int $id): ?ConfigurationProjection
    {
        if (!isset($this->drafts[$id])) return null;
        return new ConfigurationProjection(['publication_state' => 'draft']);
    }

    /** @return array<mixed> */
    public function draftPosts(): array
    {
        return array_map(static fn(int $id): array => ['ID' => $id, 'post_status' => 'draft'], array_keys($this->drafts));
    }

    /** @param array<mixed> $payload */
    public function addResource(int $id, array $payload, int $owner): void
    {
        $this->resources[$id] = new Resource($payload + ['id' => $id, 'owner_user_id' => $owner]);
        $this->windows[$id] = ['availability' => $payload['availability'], 'exceptions' => $payload['exceptions']];
    }

    public function resource(int $id): ?Resource
    {
        return $this->resources[$id] ?? parent::resource($id);
    }

    public function configurationRows(string $collection, ?int $resource_id = null, ?int $limit = null, int $after = 0): array
    {
        $rows = $resource_id === null ? null : ($this->windows[$resource_id][$collection] ?? null);
        if ($rows === null) return parent::configurationRows($collection, $resource_id, $limit, $after);

        if ($after > 0)
            $rows = array_values(array_filter($rows, static fn(array $row): bool => ($row['id'] ?? 0) > $after));

        return $limit === null ? $rows : array_slice($rows, 0, $limit);
    }

    /** AvailabilityEngine supplies active, scope, optional offering ID and an unlimited page. */
    public function resources(array $args = []): array
    {
        $resources = [];
        foreach (parent::resources($args) as $resource)
            if (!isset($this->resources[$resource->id()])) $resources[] = $resource;

        foreach ($this->resources as $resource)
        {
            if (isset($args['active']) && $args['active'] !== $resource->active()) continue;
            if (isset($args['scope']) && $args['scope'] !== $resource->scope()) continue;
            if (isset($args['offering_id']) && $args['offering_id'] !== $resource->offeringId()) continue;
            $resources[] = $resource;
        }

        return $resources;
    }

    public function duplicateResourceId(string $name, string $scope, ?int $offering_id = null, int $exclude_id = 0): int
    {
        $existing = parent::duplicateResourceId($name, $scope, $offering_id, $exclude_id);
        if ($existing && !isset($this->resources[$existing])) return $existing;
        foreach ($this->resources as $id => $resource)
        {
            if ($id === $exclude_id || $scope !== $resource->scope()
                || ($scope === ResourceScopes::OFFERING && $offering_id !== $resource->offeringId())) continue;

            if ((int) $this->database->getVar($this->database->prepare(
                'SELECT LOWER(TRIM(%s)) = LOWER(%s)', $resource->name(), trim($name)
            )) === 1) return $id;
        }

        return 0;
    }
}
