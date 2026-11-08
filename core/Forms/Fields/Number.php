<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Html;
use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Number extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'number';

    public static function html(array $args, ?Entity $entity = null): string
    {
        $args['class'] = trim('wui-input' . (Html::is_admin_context() ? ' daytidy-input ' . Html::get_daytidy_class('fields', 'admin') : '') . ' ' . (string) ($args['class'] ?? ''));
        return Form::number($args);
    }
}
