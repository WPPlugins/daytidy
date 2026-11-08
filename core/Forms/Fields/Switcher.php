<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Switcher extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'switcher';

    public static function html(array $args, ?Entity $entity = null): string
    {
        return Form::switcher($args);
    }
}
