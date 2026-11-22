<?php

namespace DayTidy\Application;

use DayTidy\Db;

/** Transaction and effects boundary shared by guest and authenticated admin writers. */
interface DurableWrite extends ClaimedWrite
{
    public function lockAuthority(Db $db): void;
    public function releaseAuthority(): void;
    public function beginBusinessWrite(): void;
    public function dispatchEffects(callable $deliver): void;
}
