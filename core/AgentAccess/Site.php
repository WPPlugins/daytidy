<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;

final class Site
{
    public const REST_NAMESPACE = 'daytidy-agent/v1';

    public static function resource(): string
    {
        return self::endpoint('');
    }

    public static function endpoint(string $path): string
    {
        $url = get_rest_url(null, self::REST_NAMESPACE . '/' . $path, 'https');
        $home = wp_parse_url(home_url('/', 'https'));
        $rest = wp_parse_url($url);
        if (!is_array($home) || !is_array($rest) || ($rest['scheme'] ?? '') !== 'https' || empty($rest['host'])
            || ($home['host'] ?? '') !== ($rest['host'] ?? '')
            || ($home['port'] ?? 443) !== ($rest['port'] ?? 443)
            || isset($rest['user']) || isset($rest['pass']) || isset($rest['fragment']))
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        return $url;
    }

    public static function origin(): string
    {
        $parts = wp_parse_url(self::endpoint(''));
        $port = $parts['port'] ?? 443;
        return 'https://' . $parts['host'] . ($port === 443 ? '' : ':' . $port);
    }

    public static function canonicalHome(): string
    {
        return untrailingslashit(home_url('/', 'https'));
    }

    /** @param array<string, mixed> $record */
    public static function matchesHome(array $record): bool
    {
        $home = self::canonicalHome();
        if (isset($record['home'])) return $record['home'] === $home;
        return ($record['issuer'] ?? '') === $home . '/' . self::REST_NAMESPACE;
    }

    private static function supported(): bool
    {
        return function_exists('sodium_crypto_secretbox')
            && function_exists('sodium_crypto_secretbox_open')
            && PHP_INT_SIZE >= 8
            && ((extension_loaded('mbstring') && function_exists('mb_convert_encoding')) || function_exists('iconv'));
    }

    public static function publicStatus(Store $store): string
    {
        if (!is_ssl()) return 'https_required';
        if (!self::supported()) return 'runtime_unavailable';
        $identity = $store->identity();
        try { $resource = self::resource(); }
        catch (ServiceError $error) { return 'url_unavailable'; }

        if (empty($identity['enabled'])) return 'disabled';
        return $identity['audience'] === $resource && self::matchesHome($identity)
            ? 'available' : 'url_changed';
    }

    public static function available(Store $store): bool
    {
        return self::publicStatus($store) === 'available';
    }

    /** Check canonical HTTPS configuration for trusted background jobs. */
    public static function configured(Store $store): bool
    {
        $identity = $store->identity();
        return !empty($identity['enabled'])
            && $identity['audience'] === self::resource()
            && self::matchesHome($identity)
            && self::supported();
    }

    public static function a2aResource(): string
    {
        return self::endpoint('a2a');
    }

    public static function a2aStatus(Store $store): string
    {
        if (!self::available($store)) return 'agent_unavailable';
        $identity = $store->identity();
        if (empty($identity['a2a_enabled'])) return 'a2a_disabled';

        try { $resource = self::a2aResource(); }
        catch (ServiceError $error) { return 'url_unavailable'; }

        return ($identity['a2a_audience'] ?? '') === $resource ? 'available' : 'url_changed';
    }

    public static function enableA2a(Store $store, bool $enabled): void
    {
        $store->atomic(static function () use ($store, $enabled): void
        {
            if ($enabled && !self::available($store)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
            $identity = $store->identity();
            $identity['a2a_enabled'] = $enabled;
            $identity['a2a_audience'] = $enabled ? self::a2aResource() : '';
            $store->saveIdentity($identity);
            (new Activity($store))->audit($enabled ? 'a2a_enable' : 'a2a_disable', 'allowed');
        });
    }

    public static function enable(Store $store, bool $enabled): void
    {
        if ($enabled && (!is_ssl() || !self::supported())) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        $store->atomic(static function () use ($store, $enabled): void
        {
            $identity = $store->identity();
            $identity['enabled'] = $enabled;
            if ($enabled)
            {
                $identity['audience'] = self::resource();
                $identity['home'] = self::canonicalHome();
            }
            else
            {
                $identity['guest_booking_enabled'] = false;
                $identity['guest_cancellation_enabled'] = false;
                unset($identity['guest_stripe_activation']);
                $identity['a2a_enabled'] = false;
            }

            $store->saveIdentity($identity);
            (new Activity($store))->audit($enabled ? 'agent_enable' : 'agent_disable', 'allowed');
        });
    }

    public static function rotate(Store $store, bool $clone): void
    {
        $store->atomic(static function () use ($store, $clone): void
        {
            $identity = $store->identity();
            $identity['enabled'] = false;
            $identity['guest_booking_enabled'] = false;
            $identity['guest_cancellation_enabled'] = false;
            unset($identity['guest_stripe_activation']);
            $identity['a2a_enabled'] = false;
            $identity['key_version']++;
            if ($clone) $identity['site_id'] = Store::id();
            (new Activity($store))->audit($clone ? 'site_clone_reset' : 'key_rotate', 'allowed');
            $store->saveIdentity($identity);
        });
    }
}
