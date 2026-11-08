<?php
namespace DayTidy\Verticals;

use DayTidy\Config;
use DayTidy\Data\OfferingTypes;

class Registry
{
    const SETTING_ENABLED_VERTICALS = 'enabled_verticals';

    /**
     * @return array<string, mixed[]>
     */
    public static function all(): array
    {
        $presets = [
            OfferingTypes::EVENT => [
                'label' => esc_html__('Event', 'daytidy'),
                'description' => esc_html__('Date-based registration with ticket-style options.', 'daytidy'),
                'duration' => 'PT2H',
                'labels' => [
                    'main' => esc_html__('Event', 'daytidy'),
                    'main_plural' => esc_html__('Events', 'daytidy'),
                    'option' => esc_html__('Ticket', 'daytidy'),
                    'option_plural' => esc_html__('Tickets', 'daytidy'),
                    'time' => esc_html__('Date & Time', 'daytidy'),
                    'action' => esc_html__('Register', 'daytidy'),
                ],
                'fields' => [
                    [
                        'key' => 'attendee_name',
                        'label' => esc_html__('Attendee Name', 'daytidy'),
                        'type' => 'text',
                        'required' => true,
                    ],
                ],
                'resources' => [
                    'enabled' => false,
                    'label' => esc_html__('Venue', 'daytidy'),
                ],
                'notifications' => [
                    'confirmation' => true,
                    'reminder' => true,
                    'admin' => true,
                ],
                'recommended_modules' => [
                    'booking/core',
                    'offering/location',
                    'offering/presenter',
                ],
            ],
            OfferingTypes::APPOINTMENT => [
                'label' => esc_html__('Appointment', 'daytidy'),
                'description' => esc_html__('One-to-one scheduled time with service and provider defaults.', 'daytidy'),
                'duration' => 'PT30M',
                'capacity' => 1,
                'labels' => [
                    'main' => esc_html__('Appointment', 'daytidy'),
                    'main_plural' => esc_html__('Appointments', 'daytidy'),
                    'option' => esc_html__('Service', 'daytidy'),
                    'option_plural' => esc_html__('Services', 'daytidy'),
                    'time' => esc_html__('Date & Time', 'daytidy'),
                    'action' => esc_html__('Book Appointment', 'daytidy'),
                ],
                'fields' => [
                    [
                        'key' => 'client_name',
                        'label' => esc_html__('Client Name', 'daytidy'),
                        'type' => 'text',
                        'required' => true,
                    ],
                ],
                'resources' => [
                    'enabled' => true,
                    'label' => esc_html__('Provider', 'daytidy'),
                ],
                'notifications' => [
                    'confirmation' => true,
                    'reminder' => true,
                    'admin' => true,
                ],
                'recommended_modules' => [
                    'booking/core',
                    'offering/host',
                ],
            ],
            OfferingTypes::SERVICE => [
                'label' => esc_html__('Service', 'daytidy'),
                'description' => esc_html__('Bookable service options with capacity and resource defaults.', 'daytidy'),
                'duration' => 'PT1H',
                'labels' => [
                    'main' => esc_html__('Service', 'daytidy'),
                    'main_plural' => esc_html__('Services', 'daytidy'),
                    'option' => esc_html__('Service Option', 'daytidy'),
                    'option_plural' => esc_html__('Service Options', 'daytidy'),
                    'time' => esc_html__('Date & Time', 'daytidy'),
                    'action' => esc_html__('Book Service', 'daytidy'),
                ],
                'fields' => [
                    [
                        'key' => 'customer_name',
                        'label' => esc_html__('Customer Name', 'daytidy'),
                        'type' => 'text',
                        'required' => true,
                    ],
                ],
                'resources' => [
                    'enabled' => true,
                    'label' => esc_html__('Resource', 'daytidy'),
                ],
                'notifications' => [
                    'confirmation' => true,
                    'reminder' => true,
                    'admin' => true,
                ],
                'recommended_modules' => [
                    'booking/core',
                    'offering/cost',
                ],
            ],
            OfferingTypes::CLASS_TYPE => [
                'label' => esc_html__('Class', 'daytidy'),
                'description' => esc_html__('Recurring or fixed sessions with pass-style options.', 'daytidy'),
                'duration' => 'PT1H',
                'labels' => [
                    'main' => esc_html__('Class', 'daytidy'),
                    'main_plural' => esc_html__('Classes', 'daytidy'),
                    'option' => esc_html__('Pass', 'daytidy'),
                    'option_plural' => esc_html__('Passes', 'daytidy'),
                    'time' => esc_html__('Session', 'daytidy'),
                    'action' => esc_html__('Register', 'daytidy'),
                ],
                'fields' => [
                    [
                        'key' => 'student_name',
                        'label' => esc_html__('Student Name', 'daytidy'),
                        'type' => 'text',
                        'required' => true,
                    ],
                ],
                'resources' => [
                    'enabled' => false,
                    'label' => esc_html__('Instructor or Room', 'daytidy'),
                ],
                'notifications' => [
                    'confirmation' => true,
                    'reminder' => true,
                    'admin' => true,
                ],
                'recommended_modules' => [
                    'booking/core',
                    'offering/recurrence',
                ],
            ],
            OfferingTypes::TOUR => [
                'label' => esc_html__('Tour', 'daytidy'),
                'description' => esc_html__('Departures with ticket options and location-friendly defaults.', 'daytidy'),
                'duration' => 'PT2H',
                'labels' => [
                    'main' => esc_html__('Tour', 'daytidy'),
                    'main_plural' => esc_html__('Tours', 'daytidy'),
                    'option' => esc_html__('Ticket', 'daytidy'),
                    'option_plural' => esc_html__('Tickets', 'daytidy'),
                    'time' => esc_html__('Departure', 'daytidy'),
                    'action' => esc_html__('Book Tour', 'daytidy'),
                ],
                'fields' => [
                    [
                        'key' => 'guest_name',
                        'label' => esc_html__('Guest Name', 'daytidy'),
                        'type' => 'text',
                        'required' => true,
                    ],
                ],
                'resources' => [
                    'enabled' => false,
                    'label' => esc_html__('Guide or Vehicle', 'daytidy'),
                ],
                'notifications' => [
                    'confirmation' => true,
                    'reminder' => true,
                    'admin' => true,
                ],
                'recommended_modules' => [
                    'booking/core',
                    'offering/location',
                ],
            ],
            OfferingTypes::DINING => [
                'label' => esc_html__('Dining', 'daytidy'),
                'description' => esc_html__('Restaurant reservations with table and party-size defaults.', 'daytidy'),
                'duration' => 'PT1H30M',
                'labels' => [
                    'main' => esc_html__('Dining Reservation', 'daytidy'),
                    'main_plural' => esc_html__('Dining Reservations', 'daytidy'),
                    'option' => esc_html__('Table', 'daytidy'),
                    'option_plural' => esc_html__('Tables', 'daytidy'),
                    'time' => esc_html__('Reservation Time', 'daytidy'),
                    'action' => esc_html__('Reserve Table', 'daytidy'),
                ],
                'fields' => [
                    [
                        'key' => 'guest_name',
                        'label' => esc_html__('Guest Name', 'daytidy'),
                        'type' => 'text',
                        'required' => true,
                    ],
                    [
                        'key' => 'party_size',
                        'label' => esc_html__('Party Size', 'daytidy'),
                        'type' => 'number',
                        'required' => true,
                    ],
                ],
                'resources' => [
                    'enabled' => true,
                    'label' => esc_html__('Table', 'daytidy'),
                ],
                'notifications' => [
                    'confirmation' => true,
                    'reminder' => true,
                    'admin' => true,
                ],
                'recommended_modules' => [
                    'booking/core',
                    'offering/location',
                ],
            ],
            OfferingTypes::CUSTOM => [
                'label' => esc_html__('Custom', 'daytidy'),
                'description' => esc_html__('Flexible offering defaults for specialized booking flows.', 'daytidy'),
                'duration' => 'PT1H',
                'labels' => [
                    'main' => esc_html__('Offering', 'daytidy'),
                    'main_plural' => esc_html__('Offerings', 'daytidy'),
                    'option' => esc_html__('Option', 'daytidy'),
                    'option_plural' => esc_html__('Options', 'daytidy'),
                    'time' => esc_html__('Session', 'daytidy'),
                    'action' => esc_html__('Book', 'daytidy'),
                ],
                'fields' => [],
                'resources' => [
                    'enabled' => false,
                    'label' => esc_html__('Resource', 'daytidy'),
                ],
                'notifications' => [
                    'confirmation' => true,
                    'reminder' => false,
                    'admin' => true,
                ],
                'recommended_modules' => [
                    'booking/core',
                ],
            ],
        ];

        return (array) apply_filters('DayTidy/F__DayTidy/Verticals/Registry__all/presets', $presets);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return (array) apply_filters(
            'DayTidy/F__DayTidy/Data/OfferingTypes__options/options',
            self::registryOptions()
        );
    }

    /**
     * @return array<string, string>
     */
    private static function registryOptions(): array
    {
        $options = [];

        foreach (self::all() as $key => $preset)
        {
            if (!is_array($preset)) continue;

            $key = sanitize_key((string) $key);
            if (!$key) continue;

            $options[$key] = (string) ($preset['label'] ?? $key);
        }

        return (array) apply_filters('DayTidy/F__DayTidy/Verticals/Registry__options/options', $options);
    }

    /**
     * @return string[]
     */
    public static function keys(): array
    {
        return array_keys(self::options());
    }

    /**
     * @return mixed[]|null
     */
    public static function preset(string $vertical): ?array
    {
        $vertical = sanitize_key($vertical);
        $presets = self::all();
        $preset = $presets[$vertical] ?? null;

        return is_array($preset) ? $preset : null;
    }

    /**
     * @return array<string, string>
     */
    public static function labels(?string $vertical = null): array
    {
        $preset = self::preset((string) ($vertical ?: OfferingTypes::DEFAULT));
        $labels = is_array($preset) && isset($preset['labels']) && is_array($preset['labels'])
            ? $preset['labels']
            : self::fallbackLabels();

        return (array) apply_filters(
            'DayTidy/F__DayTidy/Verticals/Registry__labels/labels',
            $labels,
            $vertical
        );
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function allLabels(): array
    {
        $labels = [];

        foreach (self::keys() as $vertical)
        {
            $labels[$vertical] = self::labels($vertical);
        }

        return (array) apply_filters('DayTidy/F__DayTidy/Verticals/Registry__allLabels/labels', $labels);
    }

    /**
     * @return string[]
     */
    public static function defaultEnabled(): array
    {
        return self::keys();
    }

    /**
     * @param mixed $verticals
     * @return string[]
     */
    public static function sanitizeEnabled($verticals): array
    {
        $available = array_flip(self::keys());
        $enabled = [];

        foreach (self::toList($verticals) as $vertical)
        {
            $vertical = sanitize_key((string) $vertical);
            if (!$vertical || !isset($available[$vertical]) || in_array($vertical, $enabled, true)) continue;

            $enabled[] = $vertical;
        }

        return $enabled;
    }

    /**
     * @param mixed $verticals
     * @return string[]
     */
    public static function normalizeEnabled($verticals): array
    {
        $enabled = self::sanitizeEnabled($verticals);

        return count($enabled) ? $enabled : self::defaultEnabled();
    }

    /**
     * @param mixed[]|null $module
     * @return string[]
     */
    public static function enabled(?array $module = null): array
    {
        if ($module === null)
        {
            $module = Config::module('offering/core');
        }

        return self::normalizeEnabled($module[self::SETTING_ENABLED_VERTICALS] ?? self::defaultEnabled());
    }

    /**
     * @param mixed[]|null $module
     * @return array<string, string>
     */
    public static function enabledOptions(?array $module = null, ?string $include = null): array
    {
        $all = self::options();
        $enabled = self::enabled($module);
        $options = [];

        foreach ($enabled as $vertical)
        {
            if (isset($all[$vertical])) $options[$vertical] = $all[$vertical];
        }

        $include = $include !== null ? sanitize_key($include) : '';
        if ($include && isset($all[$include]) && !isset($options[$include]))
        {
            $options[$include] = $all[$include];
        }

        return count($options) ? $options : $all;
    }

    /**
     * @param mixed[]|null $module
     * @return array<string, mixed[]>
     */
    public static function enabledPresets(?array $module = null): array
    {
        $presets = self::all();
        $enabled = self::enabled($module);
        $filtered = [];

        foreach ($enabled as $vertical)
        {
            if (isset($presets[$vertical]) && is_array($presets[$vertical]))
            {
                $filtered[$vertical] = $presets[$vertical];
            }
        }

        return $filtered;
    }

    /**
     * @param mixed[]|null $module
     * @return array<string, mixed[]>
     */
    public static function onboardingPresets(?array $module = null): array
    {
        return (array) apply_filters(
            'DayTidy/F__DayTidy/Verticals/Registry__onboardingPresets/presets',
            self::enabledPresets($module),
            $module
        );
    }

    /**
     * @return array<string, string>
     */
    private static function fallbackLabels(): array
    {
        return [
            'main' => esc_html__('Offering', 'daytidy'),
            'main_plural' => esc_html__('Offerings', 'daytidy'),
            'option' => esc_html__('Option', 'daytidy'),
            'option_plural' => esc_html__('Options', 'daytidy'),
            'time' => esc_html__('Session', 'daytidy'),
            'action' => esc_html__('Book', 'daytidy'),
        ];
    }

    /**
     * @param mixed $value
     * @return mixed[]
     */
    private static function toList($value): array
    {
        if (is_array($value)) return $value;
        if (is_string($value)) return array_map('trim', explode(',', $value));

        return [];
    }
}
