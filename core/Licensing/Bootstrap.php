<?php
namespace DayTidy\Licensing;

use DayTidy\Licensing\Admin\Notices;
use DayTidy\Licensing\Admin\Ajax\ActivateLicense;
use DayTidy\Licensing\Admin\Ajax\DeactivateLicense;
use DayTidy\Licensing\Admin\Ajax\RefreshLicense;
use DayTidy\Connect\Product;
use DayTidy\Connect\Controller;
use DayTidy\Connect\Authorization;

class Bootstrap
{
    private static bool $initialized = false;
    public function init(): void
    {
        if (self::$initialized) return;
        self::$initialized = true;
        Product::register();
        add_action('plugins_loaded', static function (): void
        {
            if (Product::active())
            {
                License::maybeRefreshRegisteredProducts();
                Authorization::resolve();
            }
        }, 9);

        if (function_exists('is_admin') && is_admin())
        {
            new ActivateLicense();
            new DeactivateLicense();
            new RefreshLicense();
            (new Controller())->init();
            (new Notices())->init();
        }
    }
}
