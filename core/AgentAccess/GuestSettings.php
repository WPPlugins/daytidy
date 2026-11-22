<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\OfferingQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Modules;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;

final class GuestSettings
{
    public static function ready(Store $store): bool
    {
        return Site::available($store) && Modules::enabled('booking/core');
    }

    public static function enabled(Store $store): bool
    {
        return self::ready($store) && !empty($store->identity()['guest_booking_enabled']);
    }

    public static function requireEnabled(Store $store): void
    {
        if (!self::enabled($store)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
    }

    public static function cancellationReady(Store $store): bool
    {
        return self::ready($store) && PortalSettings::cancellationEnabled();
    }

    public static function cancellationEnabled(Store $store): bool
    {
        return self::cancellationReady($store) && !empty($store->identity()['guest_cancellation_enabled']);
    }

    public static function cancellationMailEnabled(Store $store): bool
    {
        return Site::configured($store) && Modules::enabled('booking/core') && PortalSettings::cancellationEnabled()
            && !empty($store->identity()['guest_cancellation_enabled']);
    }

    public static function setCancellationEnabled(Store $store, bool $enabled): void
    {
        $store->atomic(static function () use ($store, $enabled): void
        {
            if ($enabled && !self::cancellationReady($store)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
            $identity = $store->identity();
            $identity['guest_cancellation_enabled'] = $enabled;
            $store->saveIdentity($identity);
            (new Activity($store))->audit($enabled ? 'guest_cancellation_enable' : 'guest_cancellation_disable', 'allowed');
        });
    }

    public static function allowsUnverified(Store $store, int $offering): bool
    {
        return in_array($offering, $store->identity()['guest_unverified_offerings'] ?? [], true);
    }

    public static function setEnabled(Store $store, bool $enabled): void
    {
        $store->atomic(static function () use ($store, $enabled): void
        {
            if ($enabled && !self::ready($store)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
            $identity = $store->identity();
            $identity['guest_booking_enabled'] = $enabled;
            if (!$enabled) unset($identity['guest_stripe_activation']);
            $store->saveIdentity($identity);
            (new Activity($store))->audit($enabled ? 'guest_enable' : 'guest_disable', 'allowed');
        });
    }

    public static function setUnverified(Store $store, string $value): void
    {
        $offerings = [];
        if ($value !== '')
        {
            if (!preg_match('/^[1-9][0-9]*(?:[ ,]+[1-9][0-9]*)*$/D', $value) || strlen($value) > 2000)
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $queries = new OfferingQueries();
            foreach (preg_split('/[ ,]+/', $value) ?: [] as $id)
            {
                $offering = PublicRequest::id($id);
                $queries->published($offering);
                $offerings[$offering] = $offering;
            }
        }

        $store->atomic(static function () use ($store, $offerings): void
        {
            $identity = $store->identity();
            $identity['guest_unverified_offerings'] = array_values($offerings);
            $store->saveIdentity($identity);
            (new Activity($store))->audit('guest_verification_policy', 'allowed');
        });
    }
}
