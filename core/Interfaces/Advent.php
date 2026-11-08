<?php
namespace DayTidy\Interfaces;

use DayTidy\Interfaces\Offering\SessionsAdapter as SessionsAdapterInterface;
use DateInterval;
use DateTimeZone;
use Exception;
use Webilia\WP\Interfaces\Entity\Post;

interface Advent extends Post
{
    /**
     * Get Offering Sessions Class
     *
     * @return SessionsAdapterInterface
     */
    public function sessions(): SessionsAdapterInterface;

    /**
     * Offering TimeZone
     *
     * @return DateTimeZone
     */
    public function getTimeZone(): DateTimeZone;

    /**
     * Render a date in the offering timezone.
     *
     * @param string $datetime
     * @param string $format
     * @return string
     */
    public function date(string $datetime, string $format = ''): string;

    /**
     * @throws Exception
     * @return DateInterval
     */
    public function getInterval(): DateInterval;
}
