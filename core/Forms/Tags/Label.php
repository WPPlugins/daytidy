<?php
namespace DayTidy\Forms\Tags;

use DayTidy\Form;

class Label
{
    /**
     * @param mixed[] $args
     * @return string
     */
    public static function html(array $args): string
    {
        return Form::label($args);
    }

    /**
     * @param mixed[] $args
     * @return string
     */
    public static function required(array $args): string
    {
        // Make it Required
        $args['required'] = true;

        return self::html($args);
    }
}
