<?php
namespace DayTidy\Modules\Booking\Offering\Handlers;

use DayTidy\Data\BookingProgressStyles;
use DayTidy\Forms\Clients\Metabox as MetaboxForm;
use DayTidy\Interfaces\Form as FormInterface;
use DayTidy\Utils;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Options extends MetaboxForm implements FormInterface
{
    public function save(Entity $entity, array $values = []): bool
    {
        // Booking Options
        $options = $this->get($values);

        // Save
        $entity->meta_save('daytidy_booking', $options);

        // Return
        return true;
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
