<?php
namespace DayTidy\Forms\Tags;

use DayTidy\Form;

class Button
{
    /**
     * @param mixed[] $args
     * @return string
     */
    public static function html(array $args): string
    {
        return Form::button($args);
    }
}
