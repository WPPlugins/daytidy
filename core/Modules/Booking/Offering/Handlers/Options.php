<?php
namespace DayTidy\Modules\Booking\Offering\Handlers;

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

        // Trim Booking Fields
        if (Arr::filled($options, 'fields')) $options['fields'] = Utils::arrayTrim($options['fields']);

        return $options;
    }
}
