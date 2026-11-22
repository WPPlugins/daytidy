<?php

namespace DayTidy\Application;

use DayTidy\Resources\Resource;
use DayTidy\Data\ResourceScopes;

/** Frozen projection decisions. These cannot authorize a subsequent query. */
final class ConfigurationPermissions implements ConfigurationAccess
{
    private int $blog;
    private bool $settings;
    private bool $allOfferings;
    private bool $allResources;
    /** @var array<int, bool> */
    private array $offerings = [];
    /** @var array<int, bool> */
    private array $resources = [];

    private function __construct() {}

    /**
     * @param list<int> $ids
     * @param list<array<string, mixed>> $rows
     */
    public static function capture(ConfigurationAccess $access, array $ids, array $rows): self
    {
        $scope = new self();
        $scope->blog = $access->blogId();
        $scope->settings = $access->settingsAllowed();
        $scope->allOfferings = $access->allOfferings();
        $scope->allResources = $access->allResources();
        foreach ($rows as $row)
        {
            if ($row['scope'] === ResourceScopes::OFFERING && (int) $row['offering_id'] > 0) $ids[] = (int) $row['offering_id'];
            $resource = new Resource($row);
            if ($access->resourceAllowed($resource)) $scope->resources[$resource->id()] = true;
        }

        foreach (array_unique($ids) as $id)
            if ($access->offeringAllowed($id)) $scope->offerings[$id] = true;
        ksort($scope->offerings);
        ksort($scope->resources);
        return $scope;
    }

    public function unchanged(self $current): bool
    {
        return $this->blog === $current->blog && $this->settings === $current->settings
            && $this->allOfferings === $current->allOfferings && $this->allResources === $current->allResources
            && $this->offerings === $current->offerings && $this->resources === $current->resources;
    }

    public function blogId(): int { return $this->blog; }

    public function assertConfigurationRead(): void
    {
        throw new ServiceError(ServiceError::FORBIDDEN);
    }

    public function settingsAllowed(): bool { return $this->settings; }
    public function allOfferings(): bool { return $this->allOfferings; }
    public function allResources(): bool { return $this->allResources; }
    public function offeringAllowed(int $id): bool { return isset($this->offerings[$id]); }
    public function resourceAllowed(Resource $resource): bool { return isset($this->resources[$resource->id()]); }
}
