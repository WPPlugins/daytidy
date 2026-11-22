<?php

namespace DayTidy\Application;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

/** Configuration wall-clock values are not generated booking availability. */
final class ConfigurationTime
{
    /**
     * @param mixed $configured
     * @return array<string, mixed>
     */
    public static function timezone($configured, ?string $inherited = null): array
    {
        $inherit = $configured === null || $configured === '' || $configured === 'global';
        $name = $inherit ? $inherited : $configured;
        $valid = is_string($name) && (in_array($name, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            || preg_match('/^[+-](?:0[0-9]|1[0-4]):[0-5][0-9]$/D', $name));
        return [
            'configured' => !$inherit && $valid ? $configured : null,
            'effective' => $valid ? $name : null,
            'source' => $valid ? ($inherit ? 'inherited' : 'stored') : ($name === null ? 'missing' : 'invalid'),
            'kind' => !$valid ? ($name === null ? 'unresolved' : 'invalid') : (preg_match('/^[+-]/', $name) ? 'fixed_offset' : 'iana'),
        ];
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>
     */
    public static function local($value, ?string $timezone): array
    {
        $result = ['local' => null, 'timezone' => $timezone, 'utc' => null, 'status' => 'invalid'];
        if ($value === null || $value === '') return array_replace($result, ['status' => 'missing']);
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(?::\d{2})?$/D', $value)) return $result;
        if (strlen($value) === 16) $value .= ':00';
        $wall = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        if (!$wall || $wall->format('Y-m-d H:i:s') !== $value) return $result;
        $result['local'] = $value;
        if ($timezone === null) return array_replace($result, ['status' => 'unresolved']);
        try { $zone = new DateTimeZone($timezone); }
        catch (Exception $error) { return $result; }

        $stamp = $wall->getTimestamp();
        $offsets = [$zone->getOffset($wall)];
        foreach ($zone->getTransitions($stamp - 172800, $stamp + 172800) ?: [] as $transition)
            $offsets[] = $transition['offset'];
        $matches = [];
        foreach (array_unique($offsets) as $offset)
        {
            $utc = $wall->setTimestamp($stamp - $offset);
            if ($utc->setTimezone($zone)->format('Y-m-d H:i:s') === $value) $matches[] = $utc;
        }

        if (count($matches) !== 1)
            return array_replace($result, ['status' => $matches ? 'ambiguous' : 'nonexistent']);
        return array_replace($result, ['utc' => $matches[0]->format('Y-m-d\TH:i:s\Z'), 'status' => 'valid']);
    }
}
