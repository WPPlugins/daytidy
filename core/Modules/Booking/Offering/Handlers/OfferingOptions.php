<?php
namespace DayTidy\Modules\Booking\Offering\Handlers;

use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Forms\Clients\Metabox as MetaboxForm;
use DayTidy\Interfaces\Form as FormInterface;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class OfferingOptions extends MetaboxForm implements FormInterface
{
    public function save(Entity $entity, array $values = []): bool
    {
        // Options
        $options = $this->get($values);
        $stored = $entity->meta_get('daytidy_offering_options', []);
        foreach ($options as $id => &$option)
            if (isset($stored[$id]['scheduling']['required_resource_ids']))
                $option['scheduling']['required_resource_ids'] = $stored[$id]['scheduling']['required_resource_ids'];
        unset($option);

        $this->storeOptions($entity, $options);

        return true;
    }

    /**
     * Store options already normalized by get(), with unchanged rows preserved.
     * @param array<mixed> $options
     */
    public function storeOptions(Entity $entity, array $options): void
    {
        $entity->meta_save('daytidy_offering_options', $options);
    }

    /**
     * Get Standardized Options
     *
     * @param mixed[] $values
     * @return mixed[]
     */
    public function get(array $values): array
    {
        // All Options
        $options = Arr::filled($values, 'options') ? $values['options'] : [];

        // Remove Template
        if (Arr::isset($options, ':o:')) unset($options[':o:']);

        $standardized = [];
        foreach ($options as $key => $option)
        {
            if (!is_array($option)) continue;

            $id = absint($option['id'] ?? $key);
            if ($id <= 0) continue;

            $option['id'] = $id;
            $option['scheduling'] = $this->scheduling($option['scheduling'] ?? []);

            $standardized[$id] = $option;
        }

        // Return Cleaned Options
        return $standardized;
    }

    /**
     * @param mixed $raw
     * @return array<string, mixed>
     */
    private function scheduling($raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        $duration = is_array($raw['duration'] ?? null) ? $raw['duration'] : [];

        $days = absint($duration['days'] ?? 0);
        $hours = absint($duration['hours'] ?? 0);
        $minutes = absint($duration['minutes'] ?? 0);
        $duration_minutes = intdiv(
            $days * DAY_IN_SECONDS + $hours * HOUR_IN_SECONDS + $minutes * MINUTE_IN_SECONDS,
            MINUTE_IN_SECONDS
        );

        return [
            'duration' => [
                'days' => $days,
                'hours' => $hours,
                'minutes' => $minutes,
            ],
            'duration_minutes' => $duration_minutes,
            'buffer_before_minutes' => absint($raw['buffer_before_minutes'] ?? 0),
            'buffer_after_minutes' => absint($raw['buffer_after_minutes'] ?? 0),
            'resource_selection_mode' => ResourceSelectionModes::normalize((string) ($raw['resource_selection_mode'] ?? ResourceSelectionModes::NONE)),
            'eligible_resource_ids' => $this->resourceIds($raw['eligible_resource_ids'] ?? []),
            'required_resource_ids' => $this->resourceIds($raw['required_resource_ids'] ?? []),
            'capacity_behavior' => OptionCapacityBehaviors::normalize((string) ($raw['capacity_behavior'] ?? OptionCapacityBehaviors::OPTION_COUNT)),
        ];
    }

    /**
     * @param mixed $raw
     * @return int[]
     */
    private function resourceIds($raw): array
    {
        if (!is_array($raw)) $raw = explode(',', (string) $raw);

        $ids = [];
        foreach ($raw as $resource_id)
        {
            $resource_id = absint($resource_id);
            if ($resource_id > 0) $ids[] = $resource_id;
        }

        return array_values(array_unique($ids));
    }
}
