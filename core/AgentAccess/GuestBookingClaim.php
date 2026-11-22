<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\GuestBooking;
use DayTidy\Application\Quote;
use DayTidy\Db;
use stdClass;

final class GuestBookingClaim implements GuestBooking
{
    private GuestOperations $operations;
    /** @var array<mixed> */
    private array $row;
    private Quote $quote;
    private stdClass $command;
    private Activity $activity;

    /** @param array<string, mixed> $row */
    public function __construct(GuestOperations $operations, array $row, Quote $quote, stdClass $command, Activity $activity)
    {
        $this->operations = $operations;
        $this->row = $row;
        $this->quote = $quote;
        $this->command = $command;
        $this->activity = $activity;
    }

    public function quote(): Quote { return $this->quote; }
    public function form(): array { return (array) $this->command->customer_fields; }
    public function participants(): array { return BookingInput::participantArrays($this->command); }
    public function contactEmail(): string { return $this->command->email; }
    public function contactVerified(): bool { return $this->row['verified']; }
    public function registersCustomer(): bool { return ($this->quote->toArray()['registration'] ?? 'none') === 'automatic'; }
    /** @return array<string, mixed> */
    public function delegatedPayment(): array { return $this->row['delegated'] ?? []; }
    public function verifiedEmail(): string { return $this->contactVerified() ? $this->contactEmail() : ''; }
    public function customerId(): int { return 0; }
    public function draftReference(): string { return $this->row['draft_reference']; }
    public function fieldsHash(): string { return $this->row['fields_hash']; }
    public function assertActive(): void { $this->operations->assertClaim($this->row); }
    public function beginBusinessWrite(): void { $this->operations->beginWrite($this->row); }
    public function lockAuthority(Db $db): void { $this->operations->lockAuthority($db, $this->row); }
    public function releaseAuthority(): void { $this->operations->releaseAuthority(); }

    public function reserveForRegistration(Db $db, int $booking, int $until): void
    {
        $this->operations->reserveForRegistration($db, $this->row, $booking, $until, $this->contactEmail(), $this->activity);
    }

    public function associate(Db $db, int $booking_id): void
    {
        $this->operations->associate($db, $this->row, $booking_id, $this->activity);
    }

    public function dispatchEffects(callable $deliver): void
    {
        $this->operations->dispatchEffects($this->row, $deliver, $this->activity);
    }

    public function attribution(): array
    {
        return ['operation_id' => $this->row['operation_id'], 'client_id' => '', 'principal_id' => '',
            'user_id' => 0, 'request_id' => $this->activity->request()];
    }
}
