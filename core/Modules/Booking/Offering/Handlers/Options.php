<?php
namespace DayTidy\Modules\Booking\Offering\Handlers;

use DayTidy\Data\BookingProgressStyles;
use DayTidy\Booking\DepositPolicy;
use DayTidy\Entities\Offering;
use DayTidy\Forms\Clients\Metabox as MetaboxForm;
use DayTidy\Interfaces\Form as FormInterface;
use DayTidy\Options\BookingForm;
use DayTidy\Utils;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Options extends MetaboxForm implements FormInterface
{
    public function save(Entity $entity, array $values = []): bool
    {
        // Booking Options
        $options = $this->forSave($entity, $values);

        // Save
        $entity->meta_save('daytidy_booking', $options);

        // Return
        return true;
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function forSave(Entity $entity, array $values): array
    {
        $options = $this->get($values);
        $current = $entity->meta_get('daytidy_booking', []);
        if ($entity instanceof Offering && array_key_exists('payment_policy', $options))
        {
            $policy = DepositPolicy::validate($options['payment_policy'], $entity->getCurrency());
            if ($policy !== null) $options['payment_policy'] = $policy;
            else
            {
                unset($options['payment_policy']);
                if (isset($current['payment_policy'])) $options['payment_policy'] = $current['payment_policy'];
                if (is_admin() && function_exists('add_settings_error'))
                    add_settings_error('daytidy_booking', 'invalid_payment_policy', __('Enter a valid deposit amount for the offering currency, or a percentage between 0 and 100.', 'daytidy'));
            }
        }
        else
        {
            unset($options['payment_policy']);
            if (isset($current['payment_policy'])) $options['payment_policy'] = $current['payment_policy'];
        }
        $history = $current['historical_fields'] ?? [];
        unset($options['historical_fields']);
        if ($history) $options['historical_fields'] = $history;
        if (!empty($options['inherit_fields_from_global_options']))
        {
            if (isset($current['fields'])) $options['fields'] = $current['fields'];
            else unset($options['fields']);
            return $options;
        }

        if (isset($options['inherit_fields_from_global_options']) && Arr::notset_or_true($current, 'inherit_fields_from_global_options'))
        {
            foreach (['booking', 'participant'] as $group)
                if (is_array($current['fields'][$group] ?? null) && $current['fields'][$group])
                    $history[$group] = $current['fields'][$group] + ($history[$group] ?? []);
            if ($history) $options['historical_fields'] = $history;
            return $options;
        }

        $fields = BookingForm::preserveRetiredFields($current['fields'] ?? [], $options['fields'] ?? []);
        if ($fields || isset($options['fields'])) $options['fields'] = $fields;
        return $options;
    }

    /**
     * Get Booking Options
     *
     * @param mixed[] $values
     * @return mixed[]
     */
    public function get(array $values): array
    {
        // Booking Options
        $options = Arr::filled($values, 'booking') ? $values['booking'] : [];

        $options['independent_appointments'] = empty($options['independent_appointments']) ? 0 : 1;
        if (isset($options['progress_style']))
        {
            $options['progress_style'] = BookingProgressStyles::normalize($options['progress_style']) ?? 'global';
        }

        // Trim Booking Fields
        if (Arr::filled($options, 'fields')) $options['fields'] = Utils::arrayTrim($options['fields']);

        return $options;
    }
}
