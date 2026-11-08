<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Nonce extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'nonce';

    public static function html(array $args, ?Entity $entity = null): string
    {
        $action = $args['action'] ?? '';
        $name = $args['name'] ?? '_wpnonce';

        return Form::nonce($action, $name);
    }
}
