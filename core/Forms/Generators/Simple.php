<?php
namespace DayTidy\Forms\Generators;

use DayTidy\Html;
use DayTidy\Forms\Fields\Agreement;
use DayTidy\Forms\Fields\Separator;
use DayTidy\Forms\Fields\Wrapper;
use DayTidy\Forms\Generator;
use DayTidy\Interfaces\Field;
use DayTidy\Interfaces\FormGenerator;
use Webilia\WP\Interfaces\Entity;

class Simple extends Generator implements FormGenerator
{
    protected int $colFirst = 3;

    protected int $colSecond = 9;

    public function generate(array $fields, ?Entity $entity = null): string
    {
        $output = '';
        foreach ($fields as $field)
        {
            // Assets
            $field->assets();

            // Field Output
            $field_output = $field->output($entity).$this->description($field);
            $label_col = $this->columnSpan($field, 'label_col', $this->colFirst);
            $field_col = $this->columnSpan($field, 'field_col', $this->colSecond);

            if ($field->type() === Separator::TYPE || $field->type() === Agreement::TYPE)
            {
                $output .= Html::is_admin_context()
                    ? '<div class="daytidy-row daytidy-field-row daytidy-field-row-offset"><div class="daytidy-col-12 daytidy-field-control ' . Html::get_daytidy_class('fields-gap', 'admin') . ' wui-field">'.$field_output.'</div></div>'
                    : '<div class="daytidy-row daytidy-field-row daytidy-field-row-offset">
                        <div class="daytidy-col-'.$label_col.' daytidy-col-label daytidy-field-label" aria-hidden="true"></div>
                        <div class="daytidy-col-'.$field_col.' daytidy-col-field daytidy-field-control wui-field ' . Html::get_daytidy_class('fields-gap', 'fe') . '">'.$field_output.'</div>
                    </div>';
            }
            else if ($field->type() === Wrapper::TYPE)
            {
                $output .= '<div class="daytidy-row daytidy-field-row daytidy-field-row-full">
                    <div class="daytidy-col-12">'.$field_output.'</div>
                </div>';
            }
            else
            {
                $output .= Html::is_admin_context()
                    ? '<div class="daytidy-row daytidy-field-row wui-field"><div class="daytidy-col-12 daytidy-field-control ' . Html::get_daytidy_class('fields-gap', 'admin') . ' wui-field">'.$this->label($field).$field_output.'</div></div>'
                    : '<div class="daytidy-row daytidy-field-row wui-field">
                        <div class="daytidy-col-'.$label_col.' daytidy-col-label daytidy-field-label">'.$this->label($field).'</div>
                        <div class="daytidy-col-'.$field_col.' daytidy-col-field daytidy-field-control wui-field ' . Html::get_daytidy_class('fields-gap', 'fe') . '">'.$field_output.'</div>
                    </div>';
            }
        }

        return $output;
    }

    private function columnSpan(Field $field, string $key, int $default): int
    {
        $span = (int) $field->get($key);
        if ($span < 1 || $span > 12) return $default;

        return $span;
    }
}
