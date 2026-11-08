<?php
namespace DayTidy\Forms\Generators;

use DayTidy\Html;
use DayTidy\Forms\Generator;
use DayTidy\Interfaces\FormGenerator;
use Webilia\WP\Interfaces\Entity;

class TaxEdit extends Generator implements FormGenerator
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

            $output .= '<tr class="form-field wui daytidy-ui">
                <td colspan="2">
                    <div class="wui-field ' . Html::get_daytidy_class('fields-gap', 'admin') . '">
                        '.$this->label($field).'
                        '.$field->output($entity).'
                        '.$this->description($field).'
                    </div>
                </td>
            </tr>';
        }

        return $output;
    }
}
