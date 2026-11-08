<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Data\Currencies;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Currency extends Select implements FieldInterface
{
    public static function html(array $args, ?Entity $entity = null): string
    {
        // Currencies
        $args['options'] = Currencies::get();

        return parent::html($args, $entity);
    }
}
