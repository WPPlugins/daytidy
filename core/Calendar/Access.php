<?php
namespace DayTidy\Calendar;

use DayTidy\Capabilities;
use DayTidy\Posts\Offering;
use DayTidy\Resources\Repository;
use DayTidy\Resources\Resource;

class Access
{
    private Repository $resources;

    public function __construct(?Repository $resources = null)
    {
        $this->resources = $resources ?: new Repository();
    }

    public function canManageFeed(string $scope, int $id): bool
    {
        if ($scope === TokenService::SCOPE_ALL) return current_user_can(Capabilities::MANAGE_BOOKINGS);

        if ($scope === TokenService::SCOPE_OFFERING)
        {
            $post = get_post($id);
            if (!$post || $post->post_type !== Offering::PT) return false;

            return Capabilities::canManageOffering($id);
        }

        if ($scope === TokenService::SCOPE_RESOURCE) return $this->canManageResource($id);

        return false;
    }

    public function canManageResource(int $resource_id): bool
    {
        if ($resource_id <= 0) return false;
        if (Capabilities::canManageAllResources()) return true;
        if (!current_user_can(Capabilities::MANAGE_OWN_RESOURCES)) return false;

        $resource = $this->resources->resource($resource_id);
        if (!$resource instanceof Resource) return false;

        $user_id = get_current_user_id();
        if ($user_id <= 0) return false;

        return $resource->ownerUserId() === $user_id || $resource->wpUserId() === $user_id;
    }
}
