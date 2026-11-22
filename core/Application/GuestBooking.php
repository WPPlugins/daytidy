<?php

namespace DayTidy\Application;

use DayTidy\Db;

/** A guest claim can authorize booking ownership without authorizing account access. */
interface GuestBooking extends DurableBookingEffects
{
    public function contactEmail(): string;

    public function contactVerified(): bool;

    public function registersCustomer(): bool;

    /** @return array<string, mixed> */
    public function delegatedPayment(): array;

    public function reserveForRegistration(Db $db, int $booking, int $until): void;
}
