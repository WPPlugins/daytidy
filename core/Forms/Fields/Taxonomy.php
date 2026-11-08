<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Taxonomy extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'taxonomy';

    public static function html(array $args, ?Entity $entity = null): string
    {
        $taxonomy = $args['taxonomy'];
        return Form::taxonomy($taxonomy, $args);
    }
}
