<?php

namespace DayTidy\Payment;

/** Verification evidence only. The credential is handled separately by the payment adapter. */
final class VerifiedGuestPayment
{
    private GuestPaymentScope $scope;
    private string $provider;
    private string $fingerprint;
    private int $expires;

    public function __construct(GuestPaymentScope $scope, string $provider, string $fingerprint, int $expires)
    {
        $this->scope = $scope;
        $this->provider = $provider;
        $this->fingerprint = $fingerprint;
        $this->expires = $expires;
    }

    public static function fingerprintFor(string $provider, string $credential): string
    {
        return hash_hmac('sha256', $provider . '-guest-payment:' . $credential, wp_salt('secure_auth'));
    }

    public function scope(): GuestPaymentScope { return $this->scope; }
    public function provider(): string { return $this->provider; }
    public function fingerprint(): string { return $this->fingerprint; }
    public function expiresAt(): int { return $this->expires; }
}
