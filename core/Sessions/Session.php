<?php
namespace DayTidy\Sessions;

use DateTimeImmutable;
use DayTidy\Recurrence\IntradaySchedule;

use DayTidy\DateRange;
use DayTidy\Slug;
use DateTime;
use DateTimeZone;
use Exception;
use DayTidy\Db;
use Webilia\WP\Formats\Time as TimeFormat;
use Webilia\WP\Formats\Date as DateFormat;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use DayTidy\Interfaces\Advent as AdventInterface;
use DayTidy\Interfaces\Session as SessionInterface;

/**
 * Session Class
 */
class Session implements SessionInterface
{
    private AdventInterface $offering;

    private DateTime $start;

    private ?DateTime $end;

    private DateTimeZone $timezone;

    /**
     * Constructor
     *
     * @param DateTime $start
     * @param AdventInterface $offering
     */
    public function __construct(DateTime $start, AdventInterface $offering)
    {
        // Offering Entity
        $this->offering = $offering;

        // Start & End
        $this->start = $start;
        $this->end = null;

        // Offering Timezone
        $this->timezone = $this->offering->getTimeZone();
    }

    /**
     * UTC columns distinguish the two occurrences of a local time at fall-back.
     * Older or incomplete records can still use the original local columns.
     */
    public static function recordTime(object $record, string $field, DateTimeZone $timezone): DateTime
    {
        $utc = $record->{$field . '_utc'} ?? '';
        if ($utc && $utc !== '0000-00-00 00:00:00')
            return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone($timezone);

        return new DateTime($record->{$field}, $timezone);
    }

    public function getTimeZone(): DateTimeZone
    {
        return $this->timezone;
    }

    public function setTimeZone(DateTimeZone $timezone): Session
    {
        $this->timezone = $timezone;
        return $this;
    }

    public function startDateTime(?string $format = null, ?DateTimeZone $tz = null): string
    {
        // DateTime Format
        $format = $format ?: DateTimeFormat::wp();

        // Generate DateTime
        return $this->getStart()
            ->setTimezone($tz ?: $this->getTimeZone())
            ->format($format);
    }

    public function startDate(?string $format = null, ?DateTimeZone $tz = null): string
    {
        // Date Format
        $format = $format ?: DateFormat::wp();

        // Generate Date
        return $this->getStart()
            ->setTimezone($tz ?: $this->getTimeZone())
            ->format($format);
    }

    public function startTime(?string $format = null, ?DateTimeZone $tz = null): string
    {
        // Time Format
        $format = $format ?: TimeFormat::wp();

        // Generate Time
        return $this->getStart()
            ->setTimezone($tz ?: $this->getTimeZone())
            ->format($format);
    }

    public function endDateTime(?string $format = null, ?DateTimeZone $tz = null): string
    {
        // DateTime Format
        $format = $format ?: DateTimeFormat::wp();

        // Generate DateTime
        return $this->getEnd()
            ->setTimezone($tz ?: $this->getTimeZone())
            ->format($format);
    }

    public function endDate(?string $format = null, ?DateTimeZone $tz = null): string
    {
        // Date Format
        $format = $format ?: DateFormat::wp();

        // Generate Date
        return $this->getEnd()
            ->setTimezone($tz ?: $this->getTimeZone())
            ->format($format);
    }

    public function endTime(?string $format = null, ?DateTimeZone $tz = null): string
    {
        // Time Format
        $format = $format ?: TimeFormat::wp();

        // Generate Time
        return $this->getEnd()
            ->setTimezone($tz ?: $this->getTimeZone())
            ->format($format);
    }

    public function periodDateTime(?DateTimeZone $tz = null): string
    {
        // Start
        $start = $this->getStart()
            ->setTimezone($tz ?: $this->getTimeZone());

        // End
        $end = $this->getEnd()
            ->setTimezone($tz ?: $this->getTimeZone());

        // Date Range
        $range = new DateRange();

        // Generate DateTime
        return $range->generate($start, $end);
    }

    public function setStart(DateTime $start): Session
    {
        $this->start = $start;
        return $this;
    }

    public function getStart(): DateTime
    {
        return $this->start;
    }

    public function setEnd(DateTime $end): Session
    {
        $this->end = $end;
        return $this;
    }

    public function getEnd(): DateTime
    {
        // Cloned Start to avoid changes on start
        $start = clone $this->getStart();

        return is_null($this->end) ? $start->add($this->offering->getInterval()) : $this->end;
    }

    public function url(array $params = []): string
    {
        // Permalink Structure
        $isPrettyURL = (bool) get_option('permalink_structure');

        // Advent URL
        $url = get_permalink($this->offering->id());

        // Clean URL
        $url = rtrim($url, '/ ');

        // Endpoint
        $key = Slug::sessions();
        $value = $this->startDateTime('YmdHis', new DateTimeZone('UTC'));

        // Add Endpoint to the URL
        if ($isPrettyURL) $url .= '/'.$key.'/'.$value;
        // Prepend it to the Params
        else $params = [$key => $value] + $params;

        // Add All Params
        $url = add_query_arg($params, $url);

        // Filter URL
        return apply_filters('DayTidy/F__DayTidy/Offering/Session__url/url', $url, $this, $params);
    }

    /**
     * Get Session by ID
     *
     * @param int $id
     * @param AdventInterface $offering
     * @return Session|null
     * @throws Exception
     */
    public static function getById(int $id, AdventInterface $offering): ?Session
    {
        // DB
        $db = new Db();

        // SQL
        $sql = "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
            FROM `#__daytidy_sessions`
            WHERE `id` = ".$id."
            ORDER BY `starts_at_utc` ASC";

        // Session Record
        $session = $db->select($sql, 'loadObject');

        // Session Object
        if ($session)
        {
            $start = self::recordTime($session, 'starts_at', $offering->getTimeZone());
            $end = self::recordTime($session, 'ends_at', $offering->getTimeZone());

            return (new Session($start, $offering))->setEnd($end);
        }

        return null;
    }

    /**
     * Get Session by Timestamp
     *
     * @param string $timestamp
     * @param AdventInterface $offering
     * @return Session|null
     * @throws Exception
     */
    public static function getByTimestamp(string $timestamp, AdventInterface $offering): ?Session
    {
        // DB
        $db = new Db();

        // Timestamp Identifier
        $datetime = new DateTime($timestamp, new DateTimeZone('UTC'));

        // Get ID
        $sql = "SELECT `id`
            FROM `#__daytidy_sessions`
            WHERE `offering_id` = ".$offering->id()."
            AND `starts_at_utc` = '".esc_sql($datetime->format(DateTimeFormat::tech()))."'
            ORDER BY `starts_at_utc` ASC";

        // Return Session
        $id = (int) $db->select($sql, 'loadResult');
        if (!$id && $offering->meta_get(IntradaySchedule::META, null) !== null)
        {
            $from = DateTimeImmutable::createFromMutable($datetime);
            IntradaySchedule::materialize($offering, $from, $from->modify('+1 second'), 1);
            $id = (int) $db->select($sql, 'loadResult');
        }

        return $id ? Session::getById($id, $offering) : null;
    }
}
