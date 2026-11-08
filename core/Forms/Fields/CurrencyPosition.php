<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Data\Currencies;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class CurrencyPosition extends Select implements FieldInterface
{
    public static function html(array $args, ?Entity $entity = null): string
    {
        // Currencies
        $args['options'] = Currencies::positions();

        return parent::html($args, $entity);
    }
}
