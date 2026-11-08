<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Html;
use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Textarea extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'textarea';

    public static function html(array $args, ?Entity $entity = null): string
    {
        $args['class'] = trim('wui-textarea' . (Html::is_admin_context() ? ' daytidy-textarea ' . Html::get_daytidy_class('fields', 'admin') : '') . ' ' . (string) ($args['class'] ?? ''));
        return Form::textarea($args);
    }
}
