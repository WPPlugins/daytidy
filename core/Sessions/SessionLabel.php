<?php
namespace DayTidy\Sessions;

use DayTidy\Interfaces\Advent as AdventInterface;
use DateInterval;
use DateTime;
use DateTimeZone;
use Webilia\WP\Formats\Date as DateFormat;

class SessionLabel
{
    public static function render(string $value, AdventInterface $offering, int $duration = 0): string
    {
        $start = new DateTime($value, new DateTimeZone('UTC'));
        $session = new Session($start, $offering);

        if ($duration > 0)
        {
            $session->setEnd((clone $start)->add(new DateInterval('PT' . $duration . 'M')));
        }
        else
        {
            $session = Session::getByTimestamp($value, $offering) ?? $session;
        }

        $timezone = $offering->getTimeZone();

        return $session->startDate(DateFormat::wp(), $timezone) . ' · '
            . $session->startTime(null, $timezone) . '–' . $session->endTime(null, $timezone);
    }
}
