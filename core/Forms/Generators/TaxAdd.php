<?php
namespace DayTidy\Forms\Generators;

use DayTidy\Html;
use DayTidy\Forms\Generator;
use DayTidy\Interfaces\FormGenerator;
use Webilia\WP\Interfaces\Entity;

class TaxAdd extends Generator implements FormGenerator
{
    public function supportsStackWrapper(): bool
    {
        return false;
    }

    public function generate(array $fields, ?Entity $entity = null): string
    {
        $output = '';
        foreach ($fields as $field)
        {
            // Assets
            $field->assets();

            $output .= '<div class="form-field wui daytidy-ui ' . Html::get_daytidy_class('fields-gap', 'admin') . '">
                '.$this->label($field).'
                '.$field->output($entity).'
                '.$this->description($field).'
            </div>';
        }

        return $output;
    }
}
