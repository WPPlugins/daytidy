<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Interfaces\Field as FieldInterface;
use DayTidy\Data\RepeatTypes as RepeatTypesData;
use Webilia\WP\Interfaces\Entity;

class RepeatTypes extends Select implements FieldInterface
{
    public static function html(array $args, ?Entity $entity = null): string
    {
        $args['options'] = RepeatTypesData::get();
        return parent::html($args);
    }
}
