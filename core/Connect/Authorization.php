<?php
namespace DayTidy\Connect;

use DayTidy\Licensing\License;
use DayTidy\Vendor\Webilia\Connect\Exception\RequestException;
use DayTidy\Vendor\Webilia\Connect\Exception\TransientException;
use Throwable;

final class Authorization
{
    public const CONTRACT = 1;
    /** @var array<string, mixed>|null */
    private static ?array $connect = null;

    /** @return array<string, mixed> */
    public static function resolve(bool $refresh = false): array
    {
        $connect = self::connect($refresh);
        $manual = License::manualActive(Product::ID);
        $record = License::record(Product::ID);
        return [
            'use' => $connect['use'] || $manual,
            'update' => $connect['update'] || ($manual && !empty($record['update_eligible'])),
            'source' => $connect['use'] ? 'connect' : ($manual ? 'manual' : 'none'),
            'verification' => $connect['verification'],
            'reason' => $connect['reason'],
            'status' => $connect['use'] ? License::STATUS_ACTIVE : License::manualStatus(Product::ID),
        ];
    }

    /** @return array<string, mixed> */
    private static function connect(bool $refresh): array
    {
        $empty = ['use' => false, 'update' => false, 'verification' => 'disconnected', 'reason' => ''];
        try { $fingerprint = Connection::fingerprint(); }
        catch (Throwable $e) { return $empty; }

        if ($fingerprint === '' || !Connection::connected()) return self::$connect = $empty;
        if (!$refresh && self::$connect !== null) return self::$connect;
        $saved = (array) get_option('daytidy_connect_authorization', []);
        if (($saved['fingerprint'] ?? '') !== $fingerprint) $saved = [];
        if (!$refresh && (int) ($saved['next_check'] ?? 0) > time()) return self::$connect = self::bounded($saved);
        $result = ['fingerprint' => $fingerprint, 'next_check' => time() + License::validationInterval(), 'reason' => '', 'verification' => 'verified'];
        foreach (['use', 'update'] as $capability)
        {
            try
            {
                // A shared SDK cache alone cannot establish our last online verification time.
                $grant = Connection::client()->authorize(Product::INTEGRATION, Product::INTEGRATION . '.' . $capability, $refresh || empty($saved[$capability . '_verified']));
                $payload = $grant->payload();
                $cached = !empty($payload['cached']);
                $last = $cached ? (int) ($saved[$capability . '_verified'] ?? 0) : time();
                $until = $grant->cacheUntil() ?? (time() + max(0, (int) ($payload['cache_for_seconds'] ?? 0)));
                $result[$capability] = $grant->allowed();
                $result[$capability . '_verified'] = $grant->allowed() ? $last : 0;
                $result[$capability . '_until'] = $grant->allowed() ? min($until, $last + License::gracePeriod()) : 0;
                if ($cached) $result['verification'] = 'cached';
                if (!$grant->allowed()) $result['reason'] = $grant->reason() ?? 'not_granted';
            }
            catch (TransientException $e)
            {
                $result['verification'] = 'unavailable';
                $result['next_check'] = time() + wp_rand(60, 120);
                foreach ([$capability, $capability . '_verified', $capability . '_until'] as $key) $result[$key] = $saved[$key] ?? 0;
            }
            catch (RequestException $e)
            {
                $result[$capability] = false;
                $result[$capability . '_until'] = 0;
                $result['reason'] = 'not_granted';
                if ($e->getCode() === 401) $result['use'] = $result['update'] = false;
            }
            catch (Throwable $e)
            {
                $result[$capability] = false;
                $result['verification'] = 'unavailable';
                $result['next_check'] = time() + 60;
            }
        }

        foreach (['use', 'update'] as $capability)
        {
            if (!empty($result[$capability]) && (int) ($result[$capability . '_until'] ?? 0) > time()) $result['next_check'] = min($result['next_check'], $result[$capability . '_until']);
        }

        if (!Connection::connected()) $result['use'] = $result['update'] = false;
        update_option('daytidy_connect_authorization', $result, false);
        return self::$connect = self::bounded($result);
    }

    /** @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private static function bounded(array $state): array
    {
        foreach (['use', 'update'] as $capability) $state[$capability] = !empty($state[$capability]) && (int) ($state[$capability . '_until'] ?? 0) > time();
        return array_merge(['verification' => 'unavailable', 'reason' => ''], $state);
    }

    public static function clear(): void
    {
        self::$connect = null;
        delete_option('daytidy_connect_authorization');
        delete_site_transient('update_plugins');
    }
}
