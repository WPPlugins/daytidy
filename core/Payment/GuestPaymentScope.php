<?php

namespace DayTidy\Payment;

use DayTidy\Application\ServiceError;

/** Server-owned terms for a single delegated payment, derived from an exact quote. */
final class GuestPaymentScope
{
    private string $site;
    private string $quote;
    private string $binding;
    private string $merchant;
    private string $sellerProfile;
    private int $amount;
    private string $currency;
    private int $issued;
    private int $expires;

    public function __construct(string $site, string $quote, string $binding, string $merchant, string $sellerProfile,
        int $amount, string $currency, int $issued, int $expires)
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $site) || !preg_match('/^[a-f0-9]{32}$/D', $quote)
            || !preg_match('/^[a-f0-9]{64}$/D', $binding) || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $merchant)
            || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $sellerProfile)
            || $amount < 1 || !preg_match('/^[a-z]{3}$/D', $currency) || $issued < 1 || $issued >= $expires)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $this->site = $site;
        $this->quote = $quote;
        $this->binding = $binding;
        $this->merchant = $merchant;
        $this->sellerProfile = $sellerProfile;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->issued = $issued;
        $this->expires = $expires;
    }

    public function site(): string { return $this->site; }
    public function quote(): string { return $this->quote; }
    public function binding(): string { return $this->binding; }
    public function merchant(): string { return $this->merchant; }
    public function sellerProfile(): string { return $this->sellerProfile; }
    public function amountMinor(): int { return $this->amount; }
    public function currency(): string { return $this->currency; }
    public function issuedAt(): int { return $this->issued; }
    public function expiresAt(): int { return $this->expires; }
}
