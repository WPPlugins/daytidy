<?php
namespace DayTidy\Admin;

use DayTidy\Connect\Permissions;
use DayTidy\Connect\Product;
use DayTidy\Menu\Menus\WebiliaConnect;
use Throwable;
use Webilia\WP\Ads;

final class CampaignBanners
{
    private const SOLUTION_ID = 6;

    private const PLACEMENTS = [
        'daytidy' => ['dashboard-top', 'dashboard-bottom'],
        'daytidy-settings' => ['settings-top', 'settings-bottom'],
        'daytidy-connect:connect' => ['connect-top'],
        'daytidy-connect:licenses' => ['licenses-top', 'licenses-bottom'],
    ];

    public static function render(string $section): string
    {
        if (!is_admin() || is_network_admin() || wp_doing_ajax()) return '';

        if ($section === 'dashboard-widget')
        {
            $screen = get_current_screen();
            if (!$screen || $screen->id !== 'dashboard' || !current_user_can('read')) return '';
        }
        else
        {
            if (!Permissions::manage()) return '';

            $menu = Screens::currentMenu();
            if (!$menu || !current_user_can($menu->capability())) return '';

            $screen = $menu->slug();
            if ($menu instanceof WebiliaConnect) $screen .= ':' . $menu->tab;
            if (!in_array($section, self::PLACEMENTS[$screen] ?? [], true)) return '';
        }

        $premium = Product::active() ? 1 : 0;
        $cache_key = 'daytidy_ads_' . $premium;
        $ads = get_transient($cache_key);
        if (!is_array($ads))
        {
            try
            {
                $ads = (new Ads(self::SOLUTION_ID))->getAds(['premium' => $premium]);
            }
            catch (Throwable $e)
            {
                $ads = [];
            }

            set_transient($cache_key, $ads, DAY_IN_SECONDS);
        }

        return is_string($ads[$section] ?? null) ? $ads[$section] : '';
    }
}
