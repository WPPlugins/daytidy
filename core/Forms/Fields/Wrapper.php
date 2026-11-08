<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Forms\Field;
use DayTidy\Forms\Generators\Simple;
use DayTidy\Interfaces\Field as FieldInterface;
use DayTidy\Interfaces\FormGenerator;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Wrapper extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'wrapper';

    public static function html(array $args, ?Entity $entity = null): string
    {
        // Fields
        $fields = Arr::ternary($args, 'fields', []);

        // Generator
        $generator = (Arr::isset($args, 'generator') and $args['generator'] instanceof FormGenerator) ? $args['generator'] : new Simple();

        // HTML
        $html = Arr::isset($args, 'html') ? $args['html'] : $generator->generate($fields, $entity);
        $class = trim('daytidy-form-stack ' . (isset($args['class']) ? esc_attr($args['class']) : ''));

        return '<div
            class="'.$class.'"
            id="'.(isset($args['id']) ? esc_attr($args['id']) : '').'"
        >'.$html.'</div>';
    }
}
