<?php
namespace DayTidy;

use Webilia\WP\Helpers\Str;
use Webilia\WP\Metadata\Post as PostMeta;
use Webilia\WP\TimeZone as BaseTimeZone;
use DateTimeZone;

class TimeZone extends BaseTimeZone
{
    /** DayTidy scheduling may override the WordPress site timezone. */
    public static function global(): DateTimeZone
    {
        $override = Config::general()->get('booking_timezone');
        if (is_string($override) && in_array($override, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true))
            return new DateTimeZone($override);

        return parent::global();
    }

    public static function inherited(): DateTimeZone
    {
        return parent::global();
    }

    public static function entity(int $post_id): DateTimeZone
    {
        $meta = new PostMeta($post_id);
        $tz = $meta->get('daytidy_timezone');

        if (Str::trim($tz) and $tz !== 'global') return new DateTimeZone($tz);

        return self::global();
    }
}
