<?php

namespace DayTidy\Application;

use DayTidy\Db;

/** Implemented by the server-side operation ledger. Never hydrate this from request data. */
interface ClaimedBooking extends ClaimedWrite
{
    public function quote(): Quote;

    /** @return array<int, mixed> Approved booking form values */
    public function form(): array;

    /** @return array<int, array{participant_row_id: string, fields: array<int|string, mixed>}> */
    public function participants(): array;

    public function verifiedEmail(): string;

    /** Verified local customer ID, or zero for a new customer. */
    public function customerId(): int;

    public function draftReference(): string;

    /** @return array{operation_id: string, client_id: string, principal_id: string, user_id: int, request_id?: string} */
    public function attribution(): array;

    /** Recheck operation ownership, exact approved command and live target authority. */
    public function assertActive(): void;

    /**
     * Persist the operation association using this connection, or throw to roll back.
     * The ledger implementation is responsible for checking its table supports transactions.
     */
    public function associate(Db $db, int $booking_id): void;
}
