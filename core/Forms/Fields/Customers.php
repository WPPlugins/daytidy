<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Customers extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'users';

    public static function html(array $args, ?Entity $entity = null): string
    {
        return Form::users($args);
    }
}
