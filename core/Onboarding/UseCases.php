<?php
namespace DayTidy\Onboarding;

use DayTidy\Data\OfferingTypes;
use DayTidy\Verticals\Registry as VerticalRegistry;
use DateInterval;
use Exception;

class UseCases
{
    const STATUS_SUPPORTED = 'supported';
    const STATUS_UNSUPPORTED = 'unsupported';

    /**
     * @return string[]
     */
    public static function supported(): array
    {
        return array_map('sanitize_key', array_keys(VerticalRegistry::all()));
    }

    public static function isSupported(string $type): bool
    {
        return in_array(sanitize_key($type), self::supported(), true);
    }

    public static function status(string $type): string
    {
        return self::isSupported($type) ? self::STATUS_SUPPORTED : self::STATUS_UNSUPPORTED;
    }

    /**
     * @return array<string, mixed[]>
     */
    public static function cards(): array
    {
        $presets = VerticalRegistry::all();
        $cards = [];

        foreach ($presets as $type => $preset)
        {
            $type = OfferingTypes::normalize((string) $type);
            if (!in_array($type, self::supported(), true)) continue;

            $preset['status'] = self::status($type);
            $preset['duration_minutes'] = self::durationMinutes((string) ($preset['duration'] ?? 'PT1H'));
            $preset['default_start_days'] = self::usesWeeklyAvailability($type) ? 1 : 7;
            $preset['resource_managed'] = OfferingTypes::isResourceManaged($type);
            $cards[$type] = $preset;
        }

        return $cards;
    }

    public static function usesWeeklyAvailability(string $type): bool
    {
        return in_array(sanitize_key($type), [
            OfferingTypes::APPOINTMENT,
            OfferingTypes::SERVICE,
            OfferingTypes::CLASS_TYPE,
            OfferingTypes::DINING,
        ], true);
    }

    private static function durationMinutes(string $duration): int
    {
        try
        {
            $interval = new DateInterval($duration);

            return ($interval->d * 1440) + ($interval->h * 60) + $interval->i;
        }
        catch (Exception $e)
        {
            return 60;
        }
    }
}
