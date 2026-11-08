<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Checkbox extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'checkbox';

    public static function html(array $args, ?Entity $entity = null): string
    {
        return Form::checkbox($args);
    }
}
