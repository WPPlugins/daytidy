<?php
namespace DayTidy\Licensing;

use DayTidy\Connect\Authorization;
use DayTidy\Connect\Product;

class Entitlements
{
    public const SUPPORTED = [
        'daytidy_pro',
        'online_payments',
        'online_refunds',
        'coupons',
        'admin_calendar',
        'advanced_reports',
        'advanced_booking_operations',
        'notification_retries',
        'resource_groups',
        'frontend_dashboard',
        'advanced_display_views',
        'calendar_sync',
    ];

    public static function allows(string $key, ?string $product_id = null): bool
    {
        $key = self::normalizeKey($key);

        if ($key === '') return false;

        if ($product_id !== null)
        {
            return self::recordAllows($key, License::record($product_id), $product_id);
        }

        foreach (Products::all() as $product)
        {
            $id = (string) ($product['id'] ?? '');

            if ($id !== '' && self::recordAllows($key, License::record($id), $id)) return true;
        }

        return false;
    }

    /**
     * @param mixed $entitlements
     * @return string[]
     */
    public static function normalizeList($entitlements): array
    {
        if (!is_array($entitlements)) return [];

        $normalized = [];

        foreach ($entitlements as $key => $value)
        {
            $entitlement = is_string($key) ? $key : (string) $value;

            if (is_string($key) && !$value) continue;

            $entitlement = self::normalizeKey($entitlement);

            if ($entitlement !== '') $normalized[] = $entitlement;
        }

        return array_values(array_unique($normalized));
    }

    public static function normalizeKey(string $key): string
    {
        $key = sanitize_key(str_replace('-', '_', $key));

        return in_array($key, self::SUPPORTED, true) ? $key : '';
    }

    /**
     * @param mixed[] $record
     */
    private static function recordAllows(string $key, array $record, string $product_id): bool
    {
        if ($product_id === Product::ID && Authorization::resolve()['source'] === 'connect') return true;
        if (!License::isActive($product_id)) return false;

        if ($key === str_replace('-', '_', sanitize_key($product_id))) return true;

        return in_array($key, self::normalizeList($record['entitlements'] ?? []), true);
    }
}
