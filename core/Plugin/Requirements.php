<?php
namespace DayTidy\Plugin;

use DayTidy\FlashMessage;
use Webilia\WP\Env;

class Requirements
{
    public static string $PHP = '7.4.0';

    public static string $WP = '5.4';

    /**
     * @param FlashMessage $messenger
     * @return bool
     */
    public static function meet(FlashMessage $messenger): bool
    {
        $meet = true;

        // PHP Version
        if (version_compare(Env::php_version(), self::$PHP, '<'))
        {
            $meet = false;

            // Add Error
            $messenger->error(
                sprintf(
                    // translators: Placeholder values.
                    esc_html__('%1$s requires PHP %2$s or higher, but your server PHP version is %3$s. Please contact your hosting provider and ask them to upgrade PHP on your server or switch to a compatible hosting provider.', 'daytidy'),
                    '<strong>DayTidy</strong>',
                    '<strong>'.self::$PHP.'</strong>',
                    '<strong>'.Env::php_version().'</strong>'
                )
            );
        }

        // WordPress Version
        if (version_compare(Env::wp_version(), self::$WP, '<'))
        {
            $meet = false;

            // Add Error
            $messenger->error(
                sprintf(
                    // translators: Placeholder values.
                    esc_html__('%1$s requires WordPress %2$s or higher, but your WordPress version is %3$s. Please update WordPress first.', 'daytidy'),
                    '<strong>DayTidy</strong>',
                    '<strong>'.self::$WP.'</strong>',
                    '<strong>'.Env::wp_version().'</strong>'
                )
            );
        }

        return $meet;
    }
}
