<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Assets;
use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Image extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'image';

    public function assets()
    {
        // Include WordPress Media Assets
        (new Assets())->media();
    }

    public static function html(array $args, ?Entity $entity = null): string
    {
        return Form::imagepicker($args);
    }
}
