<?php

namespace DayTidy\Application;

use DayTidy\Db;

/** Optional durability boundary supplied by the agent operation ledger. */
interface DurableBookingEffects extends ClaimedBooking, DurableWrite
{
    public function fieldsHash(): string;

    public function lockAuthority(Db $db): void;

    public function releaseAuthority(): void;

    /** Persist the write marker under capacity locks, before opening the business transaction. */
    public function beginBusinessWrite(): void;

    /** @param callable(): void $deliver */
    public function dispatchEffects(callable $deliver): void;
}
