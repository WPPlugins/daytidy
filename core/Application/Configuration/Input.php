<?php

namespace DayTidy\Application\Configuration;

use DayTidy\AgentAccess\Site;
use DayTidy\Application\ConfigurationTime;
use DayTidy\Application\ServiceError;

final class Input
{
    public static function invalid(string $path, string $reason = ServiceError::INVALID_ARGUMENT): void
    {
        throw new ServiceError($reason, $path);
    }

    /**
     * @param array<mixed> $keys
     * @param mixed $value
     * @return array<mixed>
     */
    public static function object($value, array $keys, string $path): array
    {
        if (!is_array($value) || array_diff(array_keys($value), $keys)) self::invalid($path);
        return $value;
    }

    /**
     * @param mixed $value
     * @return array<mixed>
     */
    public static function list($value, string $path, int $maximum = 250): array
    {
        if (!is_array($value) || array_values($value) !== $value || count($value) > $maximum)
            self::invalid($path);
        return $value;
    }

    /** @param mixed $value */
    public static function alias($value, string $path): string
    {
        if (!is_string($value) || !preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $value)) self::invalid($path);
        return $value;
    }

    /** @param mixed $value */
    public static function name($value, string $path): string
    {
        if (!is_string($value) || trim($value) === '' || strlen($value) > 190) self::invalid($path);
        $name = sanitize_text_field($value);
        if ($name === '') self::invalid($path);
        return $name;
    }

    /** @param mixed $value */
    public static function integer($value, string $path, int $min = 0, int $max = 2147483647): int
    {
        if (!is_int($value) || $value < $min || $value > $max) self::invalid($path);
        return $value;
    }

    /**
     * @return array<mixed>
     */
    public static function siteReference(int $id): array
    {
        return ['site_id' => hash('sha256', Site::canonicalHome() . '|' . get_current_blog_id()), 'id' => $id];
    }

    /** @param mixed $value */
    public static function referenceId($value, string $path): int
    {
        $reference = self::object($value, ['site_id', 'id'], $path);
        $id = self::integer($reference['id'] ?? null, "$path.id", 1);
        if (($reference['site_id'] ?? null) !== self::siteReference($id)['site_id'])
            self::invalid($path, ServiceError::NOT_FOUND);
        return $id;
    }

    /** @param mixed $value */
    public static function boolean($value, string $path): bool
    {
        if (!is_bool($value)) self::invalid($path);
        return $value;
    }

    /**
     * @param array<mixed> $choices
     * @param mixed $value
     */
    public static function choice($value, array $choices, string $path, string $reason = ServiceError::INVALID_ARGUMENT): string
    {
        if (!in_array($value, $choices, true)) self::invalid($path, $reason);
        return $value;
    }

    /** @param mixed $value */
    public static function clock($value, string $path): string
    {
        if (!is_string($value) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D', $value))
            self::invalid($path);
        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    /**
     * @param mixed $value
     * @return array<mixed>
     */
    public static function local($value, ?string $zone, string $path): array
    {
        $local = ConfigurationTime::local($value, $zone);
        if ($local['status'] !== 'valid') self::invalid($path);
        return $local;
    }

    /**
     * @param mixed $value
     * @return array<mixed>
     */
    public static function duration($value, string $path, int $minimum = 0): array
    {
        $parts = self::object($value, ['days', 'hours', 'minutes'], $path);
        $duration = [
            'days' => self::integer($parts['days'] ?? 0, "$path.days", 0, 365),
            'hours' => self::integer($parts['hours'] ?? 0, "$path.hours", 0, 23),
            'minutes' => self::integer($parts['minutes'] ?? 0, "$path.minutes", 0, 59),
        ];
        if ($duration['days'] * 1440 + $duration['hours'] * 60 + $duration['minutes'] < $minimum)
            self::invalid($path);
        return $duration;
    }
}
