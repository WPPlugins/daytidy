<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use DayTidy\Interfaces\PaymentGateway\DelegatedPayment;
use DayTidy\Payment\GuestPaymentScope;

final class GuestPayments
{
    public static function adapter(): ?DelegatedPayment
    {
        $adapter = apply_filters('DayTidy/AgentAccess/delegated_stripe', null);
        return $adapter instanceof DelegatedPayment ? $adapter : null;
    }

    /** @return array<string, mixed> */
    public static function capability(Store $store, string $currency = 'usd', int $amount = 50): array
    {
        $active = $store->identity()['guest_stripe_activation'] ?? '';
        $adapter = self::adapter();
        if (!$active || !$adapter || !GuestSettings::enabled($store)
            || !hash_equals($active, $adapter->configurationFingerprint())) return [];
        return $adapter->capability($currency, $amount);
    }

    /** @return array<string, mixed> */
    public static function settings(Store $store): array
    {
        $adapter = self::adapter();
        $settings = $adapter ? $adapter->settings() : ['reason' => 'stripe_pro_required', 'environment' => '', 'webhook' => ''];
        $settings['enabled'] = !empty($store->identity()['guest_stripe_activation']);
        $settings['active'] = (bool) self::capability($store);
        if (!GuestSettings::enabled($store)) $settings['reason'] = 'stripe_guest_booking_required';
        else if ($settings['enabled'] && !$settings['active'] && $settings['reason'] === '')
            $settings['reason'] = 'stripe_configuration_changed';
        return $settings;
    }

    public static function activate(Store $store, bool $enable): void
    {
        $fingerprint = '';
        if ($enable)
        {
            GuestSettings::requireEnabled($store);
            $adapter = self::adapter();
            if (!$adapter || !$adapter->capability('usd', 50))
                throw new ServiceError('payment_method_unsupported');
            $fingerprint = $adapter->configurationFingerprint();
            $adapter->checkConfiguration();
        }

        $store->atomic(static function () use ($store, $enable, $fingerprint): void
        {
            if ($enable)
            {
                GuestSettings::requireEnabled($store);
                $adapter = self::adapter();
                if (!$adapter || !hash_equals($fingerprint, $adapter->configurationFingerprint()))
                    throw new ServiceError('payment_method_unsupported');
            }

            $identity = $store->identity();
            $identity['guest_stripe_activation'] = $fingerprint;
            $store->saveIdentity($identity);
            (new Activity($store))->audit($enable ? 'guest_stripe_enable' : 'guest_stripe_disable', 'allowed');
        });
    }

    public static function releaseSelection(Store $store, string $operation): void
    {
        $row = $store->get('operations', $operation);
        if (empty($row['duplicate'])) return;
        $limit = $store->get('limits', $row['duplicate']);
        if (($limit['operation_id'] ?? '') === $operation) $store->delete('limits', $row['duplicate']);
    }

    /** @param array<string, mixed> $row */
    public static function scope(Store $store, array $row): GuestPaymentScope
    {
        $payment = $row['delegated'];
        return new GuestPaymentScope($store->site(), $row['quote_id'], $payment['binding'],
            $payment['merchant'], $payment['seller_profile'], $payment['amount_minor'],
            $payment['currency'], $payment['issued'], $row['grant_expires']);
    }

    /** @param array<string, mixed> $payment */
    public static function requireAdapter(Store $store, array $payment): DelegatedPayment
    {
        $capability = self::capability($store, $payment['currency'], $payment['amount_minor']);
        $adapter = self::adapter();
        if (!$adapter || !$capability || array_diff_assoc($capability, $payment))
            throw new ServiceError('payment_method_unsupported');
        return $adapter;
    }
}
