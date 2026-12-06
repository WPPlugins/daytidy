<?php
namespace DayTidy\Booking;

use DayTidy\Entities\Offering;
use DayTidy\Render\Price;

final class DepositPolicy
{
    public static function modes(): array
    {
        return [
            'full' => __('Full payment', 'daytidy'),
            'fixed' => __('Fixed deposit', 'daytidy'),
            'percentage' => __('Percentage deposit', 'daytidy'),
        ];
    }

    public static function minor(float $amount, string $currency): int
    {
        return (int) round($amount * (10 ** Price::decimals($currency)));
    }

    public static function amount(int $minor, string $currency): float
    {
        return $minor / (10 ** Price::decimals($currency));
    }

    /** A null result means the submitted policy is invalid. */
    public static function validate($policy, string $currency): ?array
    {
        if (!is_array($policy) || !is_string($policy['mode'] ?? null)) return null;
        $mode = $policy['mode'];
        if ($mode === 'full') return ['mode' => 'full'];
        if ($mode !== 'fixed' && $mode !== 'percentage') return null;
        $value = $policy['value'] ?? '';
        if (!is_scalar($value) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $value) || (float) $value <= 0)
            return null;
        if ($mode === 'percentage')
            return (float) $value < 100 ? ['mode' => $mode, 'value' => (float) $value] : null;

        $minor = self::minor((float) $value, $currency);
        if ($minor <= 0 || self::amount($minor, $currency) !== (float) $value) return null;
        return ['mode' => $mode, 'value' => (float) $value, 'currency' => strtoupper($currency)];
    }

    public static function quote(Offering $offering, array $pricing): array
    {
        $options = $offering->meta_get('daytidy_booking', []);
        $policy = $options['payment_policy'] ?? [];
        $currency = strtoupper($offering->getCurrency());
        $total = self::minor((float) $pricing['payable'], $currency);
        if ($total <= 0 || !in_array($policy['mode'] ?? '', ['fixed', 'percentage'], true)) return [];
        if ($policy['mode'] === 'fixed' && ($policy['currency'] ?? '') !== $currency)
            return ['invalid' => true];
        $validated = self::validate($policy, $currency);
        if (!$validated) return ['invalid' => true];

        $upfront = $policy['mode'] === 'fixed'
            ? self::minor($policy['value'], $currency)
            : (int) round($total * $policy['value'] / 100);
        return ['currency' => $currency, 'total' => $total, 'upfront' => min($total, max(1, $upfront)),
            'policy' => $validated];
    }
}
