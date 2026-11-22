<?php

namespace DayTidy\Application;

use DayTidy\Db;

/** Server-owned business operation; never hydrate authority from request values. */
interface ClaimedWrite
{
    public function assertActive(): void;
    public function associate(Db $db, int $booking_id): void;
}
