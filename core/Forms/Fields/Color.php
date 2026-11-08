<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Assets;
use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Color extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'color';

    public function assets()
    {
        // Include Color Picker Assets
        (new Assets())->colorpicker();
    }

    public static function html(array $args, ?Entity $entity = null): string
    {
        return Form::colorpicker($args);
    }
}
