<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Roles extends Select implements FieldInterface
{
    public static function html(array $args, ?Entity $entity = null): string
    {
        $wp_roles = array_reverse(wp_roles()->roles);

        // Roles
        $roles = [];
        foreach ($wp_roles as $key => $wp_role)
        {
            if (!isset($wp_role['name']) || trim($wp_role['name']) === '') continue;

            $roles[$key] = $wp_role['name'];
        }

        $args['options'] = $roles;
        return parent::html($args);
    }
}
