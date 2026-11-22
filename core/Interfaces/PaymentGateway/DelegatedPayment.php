<?php

namespace DayTidy\Interfaces\PaymentGateway;

use DayTidy\Payment\GuestPaymentScope;
use DayTidy\Payment\VerifiedGuestPayment;

interface DelegatedPayment extends DelegatedAuthorization
{
    /** @return array<string, mixed> */
    public function settings(): array;

    public function configurationFingerprint(): string;

    public function checkConfiguration(): void;

    /** @return array<string, mixed> Public seller identity and supported environment, or an empty array. */
    public function capability(string $currency, int $amount): array;

    /** Start the original charge only after the booking and attempt commit. */
    public function charge(int $booking, VerifiedGuestPayment $proof, string $credential, callable $validateTerms): void;

    /** Reconcile an existing attempt without initiating a charge. */
    public function reconcile(int $booking): void;
}
