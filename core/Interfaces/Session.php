<?php
namespace DayTidy\Interfaces;

use DateTime;
use DateTimeZone;
use Exception;

interface Session
{
    /**
     * Set Post Timezone
     *
     * @param DateTimeZone $timezone
     * @return $this
     */
    public function setTimeZone(DateTimeZone $timezone): Session;

    /**
     * Get Post Timezone
     *
     * @return DateTimeZone
     */
    public function getTimeZone(): DateTimeZone;

    /**
     * Get Start
     *
     * @param DateTime $start
     * @return Session
     */
    public function setStart(DateTime $start): Session;

    /**
     * Get Start
     *
     * @return DateTime
     */
    public function getStart(): DateTime;

    /**
     * Get Start
     *
     * @param DateTime $end
     * @return Session
     */
    public function setEnd(DateTime $end): Session;

    /**
     * Get Start
     *
     * @return DateTime
     * @throws Exception
     */
    public function getEnd(): DateTime;

    /**
     * Return Start DateTime
     *
     * @param string|null $format
     * @param DateTimeZone|null $tz
     * @return string
     */
    public function startDateTime(?string $format = null, ?DateTimeZone $tz = null): string;

    /**
     * Return Start Date
     *
     * @param string|null $format
     * @param DateTimeZone|null $tz
     * @return string
     */
    public function startDate(?string $format = null, ?DateTimeZone $tz = null): string;

    /**
     * Return Start Time
     *
     * @param string|null $format
     * @param DateTimeZone|null $tz
     * @return string
     */
    public function startTime(?string $format = null, ?DateTimeZone $tz = null): string;

    /**
     * Return End DateTime
     *
     * @param string|null $format
     * @param DateTimeZone|null $tz
     * @return string
     * @throws Exception
     */
    public function endDateTime(?string $format = null, ?DateTimeZone $tz = null): string;

    /**
     * Return End Date
     *
     * @param string|null $format
     * @param DateTimeZone|null $tz
     * @return string
     * @throws Exception
     */
    public function endDate(?string $format = null, ?DateTimeZone $tz = null): string;

    /**
     * Return End Time
     *
     * @param string|null $format
     * @param DateTimeZone|null $tz
     * @return string
     * @throws Exception
     */
    public function endTime(?string $format = null, ?DateTimeZone $tz = null): string;

    /**
     * Return Period DateTime
     *
     * @param DateTimeZone|null $tz
     * @return string
     * @throws Exception
     */
    public function periodDateTime(?DateTimeZone $tz = null): string;

    /**
     * Return URL of session
     *
     * @param mixed[] $params
     * @return string
     */
    public function url(array $params = []): string;
}
