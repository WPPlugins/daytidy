<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Html;
use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Submit extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'submit';

    public static function html(array $args, ?Entity $entity = null): string
    {
        $args['class'] = trim('wui-button' . (Html::is_admin_context() ? ' daytidy-button' : '') . ' ' . (string) ($args['class'] ?? 'daytidy-form-submit'));
        return Form::submit($args);
    }
}
