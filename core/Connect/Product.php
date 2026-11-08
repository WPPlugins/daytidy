<?php
namespace DayTidy\Connect;

use DayTidy\Licensing\Products;

final class Product
{
    public const ID = 'daytidy-pro';
    public const BASENAME = 'daytidy-pro/daytidy-pro.php';
    public const BROKER = 'daytidy';
    public const INTEGRATION = 'daytidy:daytidy-pro';

    public static function register(): void
    {
        Products::register(['id' => self::ID, 'name' => 'DayTidy Pro', 'plugin' => self::BASENAME]);
    }

    public static function installed(): bool
    {
        if (!function_exists('get_plugins')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
        return isset(get_plugins()[self::BASENAME]);
    }

    /** @phpstan-impure */
    public static function active(): bool
    {
        if (!function_exists('is_plugin_active')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
        return is_plugin_active(self::BASENAME) || is_plugin_active_for_network(self::BASENAME);
    }

    public static function version(): string
    {
        if (!self::installed()) return '';
        return (string) (get_plugins()[self::BASENAME]['Version'] ?? '');
    }
}
