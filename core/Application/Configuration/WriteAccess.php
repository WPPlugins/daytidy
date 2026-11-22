<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationAccess;

interface WriteAccess extends ConfigurationAccess
{
    public function userId(): int;
    public function groupAllowed(int $id): bool;
    public function globalResourceCreateAllowed(): bool;
    /**
     * @param array<mixed> $after
     * @param array<mixed>|null $before
     * @param array<mixed> $offeringIds
     */
    public function assertResourceEffects(?array $before, array $after, array $offeringIds): void;
    public function created(string $kind, int $id): void;
}
