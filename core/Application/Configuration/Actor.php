<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Capabilities;
use DayTidy\Data\ResourceScopes;
use DayTidy\Resources\OfferingResourceManager;
use DayTidy\Resources\Resource;

/** Authority comes from the authenticated first-party WordPress request. */
final class Actor implements WriteAccess
{
    private int $blog;
    private int $user;

    private function __construct()
    {
        $this->blog = (int) get_current_blog_id();
        $this->user = get_current_user_id();
        $this->assertConfigurationRead();
    }

    public static function current(): self { return new self(); }
    public function blogId(): int { return $this->blog; }
    public function userId(): int { return $this->user; }
    public function globalResourceCreateAllowed(): bool { return $this->allResources(); }
    /**
     * @param array<mixed> $after
     * @param array<mixed>|null $before
     * @param array<mixed> $offeringIds
     */
    public function assertResourceEffects(?array $before, array $after, array $offeringIds): void {}
    public function created(string $kind, int $id): void {}

    public function assertConfigurationRead(): void
    {
        if ($this->blog !== (int) get_current_blog_id() || !$this->user || $this->user !== get_current_user_id()
            || (is_multisite() && !is_user_member_of_blog($this->user, $this->blog) && !is_super_admin($this->user)))
            throw new ServiceError(ServiceError::FORBIDDEN);
    }

    public function settingsAllowed(): bool { return $this->can(Capabilities::MANAGE_SETTINGS); }
    public function allOfferings(): bool { return $this->can(Capabilities::MANAGE_OFFERINGS); }
    public function allResources(): bool { return $this->can(Capabilities::MANAGE_RESOURCES); }

    public function offeringAllowed(int $id): bool
    {
        return Capabilities::userCanManageOffering($this->user, $id);
    }

    public function groupAllowed(int $id): bool
    {
        return (new OfferingResourceManager())->userCanManageAllResources($this->user, $id);
    }

    public function resourceAllowed(Resource $resource): bool
    {
        if ($resource->scope() === ResourceScopes::OFFERING && $this->groupAllowed((int) $resource->offeringId()))
            return true;
        return $this->allResources()
            || ($this->can(Capabilities::MANAGE_OWN_RESOURCES) && $resource->ownerUserId() === $this->user);
    }

    private function can(string $capability): bool
    {
        return user_can($this->user, $capability);
    }
}
