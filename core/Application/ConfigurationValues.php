<?php

namespace DayTidy\Application;

/** Small typed field builders. Malformed values never echo arbitrary stored data. */
final class ConfigurationValues
{
    /**
     * @param mixed $value
     * @param int|string|bool|null $fallback
     * @return array<string, mixed>
     */
    public static function field($value, string $type, $fallback = null, string $fallbackSource = 'default'): array
    {
        $missing = $value === null || $value === '';
        $valid = false;
        $normalized = null;
        if (!$missing)
        {
            if ($type === 'integer')
            {
                $valid = (is_int($value) && $value >= 0)
                    || (is_string($value) && preg_match('/^(?:0|[1-9][0-9]*)$/D', $value)
                        && strlen($value) <= strlen((string) PHP_INT_MAX)
                        && (strlen($value) < strlen((string) PHP_INT_MAX) || strcmp($value, (string) PHP_INT_MAX) <= 0));
                if ($valid) $normalized = (int) $value;
            }
            else if ($type === 'boolean')
            {
                $valid = in_array($value, [true, false, 0, 1, '0', '1'], true);
                if ($valid) $normalized = in_array($value, [true, 1, '1'], true);
            }
            else
            {
                $valid = is_string($value);
                if ($valid) $normalized = $value;
            }
        }

        return [
            'configured' => $normalized,
            'effective' => $valid ? $normalized : ($missing ? $fallback : null),
            'source' => $valid ? 'stored' : ($missing ? ($fallback === null ? 'missing' : $fallbackSource) : 'invalid'),
        ];
    }

    /**
     * @param mixed $value
     * @param list<string> $allowed
     * @return array<string, mixed>
     */
    public static function choice($value, array $allowed, ?string $fallback = null, string $source = 'default'): array
    {
        $field = self::field($value, 'string', $fallback, $source);
        if ($field['effective'] !== null && !in_array($field['effective'], $allowed, true))
            return ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        return $field;
    }
}
