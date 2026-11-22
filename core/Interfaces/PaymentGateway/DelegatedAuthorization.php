<?php

namespace DayTidy\Interfaces\PaymentGateway;

use DayTidy\Payment\GuestPaymentScope;
use DayTidy\Payment\VerifiedGuestPayment;

interface DelegatedAuthorization
{
    /**
     * Retrieve and verify provider-issued, customer-authorized proof for the server-owned scope.
     * This is a read-only operation. Verification does not consume the grant or settle payment.
     */
    public function verify(GuestPaymentScope $scope, string $credential): VerifiedGuestPayment;
}
