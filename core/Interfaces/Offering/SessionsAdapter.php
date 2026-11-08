<?php
namespace DayTidy\Interfaces\Offering;

use DateTime;
use DayTidy\Sessions\Session;
use Exception;

interface SessionsAdapter
{
    /**
     * Get upcoming sessions
     *
     * @param DateTime $after
     * @param int      $count
     * @throws Exception
     * @return Session[]
     */
    public function upcoming(DateTime $after, int $count = 20): array;

    /**
     * Get ongoing sessions
     *
     * @param DateTime $now
     * @param int      $count
     * @throws Exception
     * @return Session[]
     */
    public function ongoing(DateTime $now, int $count = 20): array;

    /**
     * Get ongoing or upcoming sessions
     *
     * @param DateTime $now
     * @param int      $count
     * @throws Exception
     * @return Session[]
     */
    public function ongoingOrUpcoming(DateTime $now, int $count = 20): array;

    /**
     * Get past sessions
     *
     * @param DateTime $before
     * @param int      $count
     * @throws Exception
     * @return Session[]
     */
    public function past(DateTime $before, int $count = 20): array;

    /**
     * Get ongoing or upcoming sessions
     *
     * @param int $count
     * @throws Exception
     * @return Session[]
     */
    public function availableForBooking(int $count = 20): array;

    /**
     * Get ongoing or upcoming unique dates
     *
     * @param int $count
     * @throws Exception
     * @return Session[]
     */
    public function availableUniqueDates(int $count = 20): array;

    /**
     * Get ongoing or upcoming unique dates without availability filtering.
     *
     * @param int $count
     * @throws Exception
     * @return Session[]
     */
    public function upcomingUniqueDates(int $count = 20): array;

    /**
     * Get sessions within a date
     *
     * @param DateTime $date
     * @param bool     $available_only
     * @throws Exception
     * @return Session[]
     */
    public function day(DateTime $date, bool $available_only = true): array;

    /**
     * Get sessions that start inside a local date range.
     *
     * @return Session[]
     */
    public function range(DateTime $start, DateTime $end, bool $available_only = true): array;

    /**
     * Get session from request
     *
     * @return Session|null
     * @throws Exception
     */
    public function requested(): ?Session;

    /**
     * Get active session.
     *
     * If an session exists in request, it will return it from the request, otherwise
     * it will return first upcoming or ongoing session, if there is no ongoing or upcoming session,
     * then it will return the last expired session.
     *
     * @return Session
     * @throws Exception
     */
    public function active(): Session;

    /**
     * Get next session.
     *
     * If an session exists in request, it will return next session after requested
     * session, otherwise it will return next upcoming session, if there is no
     * upcoming session, it will return nothing.
     *
     * @return Session|null
     * @throws Exception
     */
    public function next(): ?Session;

    /**
     * Get previous session.
     *
     * If an session exists in request, it will return previous session before the
     * requested session, otherwise it will return first past session,
     * if there is no past session, it will return nothing.
     *
     * @return Session|null
     * @throws Exception
     */
    public function previous(): ?Session;

    /**
     * Get first session.
     *
     * It always returns first session.
     *
     * @return Session
     * @throws Exception
     */
    public function first(): Session;

    /**
     * Get last session.
     *
     * It always returns last session.
     *
     * @return Session
     * @throws Exception
     */
    public function last(): Session;
}
