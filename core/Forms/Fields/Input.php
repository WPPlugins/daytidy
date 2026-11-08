<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;

class Input extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'text';
}
