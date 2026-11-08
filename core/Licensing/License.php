<?php
namespace DayTidy\Licensing;

use DayTidy\Connect\Authorization;
use DayTidy\Connect\Product;

class License
{
    public const STATUS_MISSING = 'missing';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INVALID = 'invalid';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_UNAVAILABLE = 'unavailable';

    public static function status(string $product_id = 'daytidy-pro'): string
    {
        return $product_id === Product::ID ? (string) Authorization::resolve()['status'] : self::manualStatus($product_id);
    }

    public static function manualStatus(string $product_id = 'daytidy-pro'): string
    {
        return self::normalizeStatus((string) (self::storage()->get($product_id)['status'] ?? self::STATUS_MISSING));
    }

    public static function isActive(string $product_id = 'daytidy-pro'): bool
    {
        return $product_id === Product::ID ? (bool) Authorization::resolve()['use'] : self::manualActive($product_id);
    }

    public static function manualActive(string $product_id = 'daytidy-pro'): bool
    {
        $record = self::storage()->get($product_id);
        $status = self::normalizeStatus((string) ($record['status'] ?? self::STATUS_MISSING));

        if ($status === self::STATUS_ACTIVE) return true;

        if ($status !== self::STATUS_UNAVAILABLE) return false;

        $last_valid_at = absint($record['last_valid_at'] ?? 0);

        return $last_valid_at > 0 && $last_valid_at + self::gracePeriod() >= time();
    }

    /**
     * @return mixed[]
     */
    public static function record(string $product_id = 'daytidy-pro'): array
    {
        return self::storage()->get($product_id);
    }

    public static function validationInterval(): int
    {
        return max(HOUR_IN_SECONDS, absint(apply_filters(
            'DayTidy/F__DayTidy/Licensing/License__validationInterval/seconds',
            DAY_IN_SECONDS
        )));
    }

    public static function gracePeriod(): int
    {
        return max(0, absint(apply_filters(
            'DayTidy/F__DayTidy/Licensing/License__gracePeriod/seconds',
            7 * DAY_IN_SECONDS
        )));
    }

    /**
     * @return mixed[]
     */
    public static function activate(string $product_id, string $license_key): array
    {
        $license_key = sanitize_text_field($license_key);

        if ($license_key === '')
        {
            (new ApiClient())->clear($product_id);

            $record = self::storage()->save($product_id, [
                'license_key' => '',
                'status' => self::STATUS_MISSING,
                'activation_id' => '',
                'site_id' => '',
                'expires_at' => '',
                'renews_at' => '',
                'plan' => '',
                'entitlements' => [],
                'update_eligible' => false,
                'last_valid_at' => 0,
                'last_response_status' => self::STATUS_MISSING,
                'last_error' => __('Please enter a license key.', 'daytidy'),
            ]);

            return self::result(false, self::STATUS_MISSING, __('Please enter a license key.', 'daytidy'), $record);
        }

        $result = (new ApiClient())->activate($product_id, $license_key);
        $record = self::saveResult($product_id, $result, self::activationOverrides($license_key, $result));

        if ((bool) $result['success'])
        {
            do_action('DayTidy/A__DayTidy/Licensing/License__activated', $product_id, $record, $result);
        }

        return self::result((bool) $result['success'], (string) $result['status'], (string) $result['message'], $record);
    }

    /**
     * @return mixed[]
     */
    public static function deactivate(string $product_id): array
    {
        $stored = self::storage()->get($product_id);

        if ((string) ($stored['license_key'] ?? '') === '')
        {
            $record = self::storage()->save($product_id, [
                'license_key' => '',
                'status' => self::STATUS_INACTIVE,
                'activation_id' => '',
                'site_id' => '',
                'expires_at' => '',
                'renews_at' => '',
                'plan' => '',
                'entitlements' => [],
                'update_eligible' => false,
                'last_error' => '',
                'last_response_status' => self::STATUS_INACTIVE,
                'last_validated_at' => time(),
                'last_valid_at' => 0,
            ]);

            return self::result(true, self::STATUS_INACTIVE, __('No license key is saved for this product.', 'daytidy'), $record);
        }

        $result = (new ApiClient())->deactivate($product_id, $stored);

        if ((bool) $result['success'])
        {
            $record = self::storage()->save($product_id, [
                'license_key' => '',
                'status' => self::STATUS_INACTIVE,
                'activation_id' => '',
                'site_id' => '',
                'expires_at' => '',
                'renews_at' => '',
                'plan' => '',
                'entitlements' => [],
                'update_eligible' => false,
                'last_error' => '',
                'last_response_status' => self::STATUS_INACTIVE,
                'last_validated_at' => time(),
                'last_valid_at' => 0,
            ]);
        }
        else
        {
            $record = self::saveResult($product_id, $result);
        }

        if ((bool) $result['success'])
        {
            do_action('DayTidy/A__DayTidy/Licensing/License__deactivated', $product_id, $record, $result);
        }

        return self::result((bool) $result['success'], (string) $record['status'], (string) $result['message'], $record);
    }

    /**
     * @return mixed[]
     */
    public static function refresh(string $product_id): array
    {
        $stored = self::storage()->get($product_id);

        if ((string) ($stored['license_key'] ?? '') === '')
        {
            $record = self::storage()->save($product_id, [
                'status' => self::STATUS_MISSING,
                'last_error' => '',
            ]);

            return self::result(false, self::STATUS_MISSING, __('No license key is saved for this product.', 'daytidy'), $record);
        }

        $result = (new ApiClient())->validate($product_id, $stored);
        $record = self::saveResult($product_id, $result);

        do_action('DayTidy/A__DayTidy/Licensing/License__refreshed', $product_id, $record, $result);

        return self::result((bool) $result['success'], (string) $result['status'], (string) $result['message'], $record);
    }

    public static function maybeRefresh(string $product_id): void
    {
        $record = self::storage()->get($product_id);

        if ((string) ($record['license_key'] ?? '') === '') return;
        if (absint($record['last_validated_at'] ?? 0) + self::validationInterval() > time()) return;

        self::refresh($product_id);
    }

    public static function maybeRefreshRegisteredProducts(): void
    {
        foreach (Products::all() as $product)
        {
            self::maybeRefresh((string) $product['id']);
        }
    }

    public static function normalizeStatus(string $status): string
    {
        $status = sanitize_key($status);

        if (in_array($status, [
            self::STATUS_ACTIVE,
            self::STATUS_INVALID,
            self::STATUS_EXPIRED,
            self::STATUS_INACTIVE,
            self::STATUS_UNAVAILABLE,
            self::STATUS_MISSING,
        ], true))
        {
            return $status;
        }

        return self::STATUS_MISSING;
    }

    private static function storage(): Storage
    {
        return new Storage();
    }

    /**
     * @param mixed[] $result
     * @param mixed[] $overrides
     * @return mixed[]
     */
    private static function saveResult(string $product_id, array $result, array $overrides = []): array
    {
        $record = isset($result['record']) && is_array($result['record']) ? $result['record'] : [];
        $status = self::normalizeStatus((string) ($result['status'] ?? $record['status'] ?? self::STATUS_UNAVAILABLE));
        $record['status'] = $status;
        $record['last_validated_at'] = time();

        if ($status === self::STATUS_ACTIVE)
        {
            $record['last_valid_at'] = time();
            $record['last_error'] = '';
        }
        else if (in_array($status, [
            self::STATUS_MISSING,
            self::STATUS_INVALID,
            self::STATUS_EXPIRED,
            self::STATUS_INACTIVE,
        ], true))
        {
            $record['last_valid_at'] = 0;
            $record['expires_at'] = '';
            $record['renews_at'] = '';
            $record['plan'] = '';
            $record['entitlements'] = [];
            $record['update_eligible'] = false;
        }

        return self::storage()->save($product_id, array_merge($record, $overrides));
    }

    /**
     * @param mixed[] $result
     * @return mixed[]
     */
    private static function activationOverrides(string $license_key, array $result): array
    {
        if ((bool) ($result['success'] ?? false))
        {
            return ['license_key' => $license_key];
        }

        $status = self::normalizeStatus((string) ($result['status'] ?? self::STATUS_UNAVAILABLE));

        if ($status === self::STATUS_UNAVAILABLE)
        {
            return [];
        }

        return [
            'license_key' => $license_key,
            'activation_id' => '',
            'site_id' => '',
        ];
    }

    /**
     * @param mixed[] $record
     * @return mixed[]
     */
    private static function result(bool $success, string $status, string $message, array $record): array
    {
        $status = self::normalizeStatus($status);

        if ($message === '') $message = self::messageForStatus($status);

        return [
            'success' => $success,
            'status' => $status,
            'message' => $message,
            'record' => $record,
        ];
    }

    public static function messageForStatus(string $status): string
    {
        switch (self::normalizeStatus($status))
        {
            case self::STATUS_ACTIVE:
                return __('License is active. DayTidy Pro business operations, automation, payments, advanced display, reports, and commercial workflows are available according to this license.', 'daytidy');

            case self::STATUS_INVALID:
                return __('License is invalid. DayTidy Free booking essentials remain available, but DayTidy Pro workflows require a valid license key.', 'daytidy');

            case self::STATUS_EXPIRED:
                return __('License has expired. DayTidy Free booking essentials remain available, but DayTidy Pro workflows require an active license.', 'daytidy');

            case self::STATUS_INACTIVE:
                return __('License is inactive. DayTidy Free booking essentials remain available; activate DayTidy Pro to use business operations, automation, payments, advanced display, reports, and commercial workflows.', 'daytidy');

            case self::STATUS_UNAVAILABLE:
                return __('License server is temporarily unavailable. DayTidy keeps using the last known Pro status when possible, and DayTidy Free booking essentials remain available.', 'daytidy');
        }

        return __('License is missing. DayTidy Free booking essentials remain available; add a DayTidy Pro license for business operations, automation, payments, advanced display, reports, and commercial workflows.', 'daytidy');
    }
}
