<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Separator extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'separator';

    public static function html(array $args, ?Entity $entity = null): string
    {
        // HTML provided
        if (Arr::isset($args, 'html')) return $args['html'];

        // Generate Separator
        return Form::separator($args);
    }
}
