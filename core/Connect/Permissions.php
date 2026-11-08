<?php
namespace DayTidy\Connect;

use DayTidy\Capabilities;

final class Permissions
{
    public static function manage(): bool
    {
        return current_user_can('manage_options') && current_user_can(Capabilities::MANAGE_SETTINGS);
    }

    public static function enforce(): void
    {
        if (!self::manage()) wp_die(esc_html__('You are not allowed to manage Webilia Connect.', 'daytidy'), '', ['response' => 403]);
    }
}
