<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Editor extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'editor';

    public static function html(array $args, ?Entity $entity = null): string
    {
        return Form::editor($args);
    }
}
