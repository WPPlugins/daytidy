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
                <th scope="row">'.$this->label($field).'</th>
                <td>
                    <div class="wui-field ' . Html::get_daytidy_class('fields-gap', 'admin') . '">
                        '.$field->output($entity).'
                    </div>
                    '.$this->description($field).'
                </td>
            </tr>';
        }

        return $output;
    }
}
