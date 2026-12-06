<?php
namespace DayTidy\Interfaces\PaymentGateway;

interface Installments extends Online
{
    /** Return the provider reference and payment URL, or an empty array while the result is uncertain. */
    public function openInstallment(int $booking, array $attempt, string $return): array;

    /** Return pending, failed, or paid with the verified reference, amount in minor units, and currency. */
    public function inspectInstallment(array $attempt, bool $close): array;

    /** Return a verified ID, failed, review, pending:<provider ID>, or an empty string to retry later. */
    public function refundInstallment(array $payment, int $amount, string $request): string;
}
