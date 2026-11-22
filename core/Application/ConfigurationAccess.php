<?php

namespace DayTidy\Application;

use DayTidy\Resources\Resource;

/** Trusted server policy, never constructed from caller-supplied permission flags. */
interface ConfigurationAccess
{
    public function blogId(): int;
    public function assertConfigurationRead(): void;
    public function settingsAllowed(): bool;
    public function offeringAllowed(int $id): bool;
    public function resourceAllowed(Resource $resource): bool;
    public function allOfferings(): bool;
    public function allResources(): bool;
}
