<?php
namespace DayTidy;

use Webilia\WP\Helpers\Str;
use Webilia\WP\Metadata\Post as PostMeta;
use Webilia\WP\TimeZone as BaseTimeZone;
use DateTimeZone;

class TimeZone extends BaseTimeZone
{
    public static function entity(int $post_id): DateTimeZone
    {
        $meta = new PostMeta($post_id);
        $tz = $meta->get('daytidy_timezone');

        if (Str::trim($tz) and $tz !== 'global') return new DateTimeZone($tz);

        return self::global();
    }
}
