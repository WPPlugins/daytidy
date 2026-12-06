<?php
namespace DayTidy\Sessions\Adapters;

use DayTidy\Application\ServiceError;
use DayTidy\Application\Configuration\Schedule;
use DayTidy\Data\RepeatTypes;
use DayTidy\Db\SessionScheduler;
use DayTidy\Entities\Offering;
use DayTidy\Recurrence\IntradaySchedule;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\Sessions\Session;
use DayTidy\Interfaces\Offering\SessionsAdapter;
use DayTidy\Slug;
use DayTidy\Utils;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use DayTidy\Interfaces\Advent as AdventInterface;
use DateTimeZone;
use Exception;
use DayTidy\Db;
use Webilia\WP\Helpers\Arr;

abstract class Adapter implements SessionsAdapter
{
    const UPCOMING = 'upcoming';
    const ONGOING = 'ongoing';
    const ONGOING_OR_UPCOMING = 'ongoing_or_upcoming';
    const PAST = 'past';
    const DAY = 'day';
    const SCHEDULE_LOOKAHEAD_DAYS = 30;
    const SCHEDULE_APPEND_ATTEMPTS = 8;

    protected AdventInterface $offering;
    private bool $search_schedule_exhausted = false;
    private int $search_schedule_appends = 0;

    /**
     * Constructor
     *
     * @param AdventInterface $offering
     */
    public function __construct(AdventInterface $offering)
    {
        // Offering Entity
        $this->offering = $offering;
    }

    /**
     * Get Session Adapter
     *
     * @param AdventInterface $offering
     * @return self
     */
    public static function get(AdventInterface $offering): self
    {
        // Offering Frequency
        $frequency = $offering->meta_get('daytidy_freq', 'custom');

        if ($frequency === 'custom') return new Custom($offering);
        else return new Recurring($offering);
    }

    public function requested(): ?Session
    {
        $session = get_query_var(Slug::sessions());
        if ($session)
        {
            return Session::getByTimestamp($session, $this->offering);
        }

        return null;
    }

    public function active(bool $use_requested = true): Session
    {
        // From Request
        if ($use_requested && ($requested = $this->requested())) return $requested;

        // Now
        $now = new DateTime('now', new DateTimeZone('UTC'));

        // First Ongoing or Upcoming
        $ongoingOrUpcoming = $this->ongoingOrUpcoming($now, 1);
        if (count($ongoingOrUpcoming)) return $ongoingOrUpcoming[0];

        // Last Session
        return $this->last();
    }

    public function next(): ?Session
    {
        // Timezone
        $TZ = new DateTimeZone('UTC');

        // Now
        $now = $this->active()->getStart()->setTimeZone($TZ);

        // First Upcoming
        $upcoming = $this->upcoming($now, 1);

        // Next Session
        $next = null;
        if (count($upcoming)) $next = current($upcoming);

        return $next;
    }

    public function previous(): ?Session
    {
        // Timezone
        $TZ = new DateTimeZone('UTC');

        // Now
        $now = $this->active()->getStart()->setTimeZone($TZ);

        // First Past
        $past = $this->past($now, 1);

        // Previous Session
        $previous = null;
        if (count($past)) $previous = current($past);

        return $previous;
    }

    public function first(): Session
    {
        return $this->tailOrHead();
    }

    public function last(): Session
    {
        return $this->tailOrHead(false);
    }

    /**
     * Get one Session from Tail or Head
     *
     * @param bool $tail
     * @return Session
     * @throws Exception
     */
    public function tailOrHead(bool $tail = true): Session
    {
        IntradaySchedule::materialize($this->offering, null, null, 1, $tail ? 'window' : 'last');

        // Database
        $db = new Db();

        // SQL
        $sql = $db->prepare(
            "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
            FROM `#__daytidy_sessions`
            WHERE `offering_id` = %d
            ORDER BY `starts_at_utc` " . ($tail ? 'ASC' : 'DESC') . "
            LIMIT 1",
            $this->offering->id()
        );

        // Session Record
        $session = $db->select($sql, 'loadObject');

        if (!$session) throw new Exception('No sessions found for this offering.');

        $start = Session::recordTime($session, 'starts_at', $this->offering->getTimeZone());
        $end = Session::recordTime($session, 'ends_at', $this->offering->getTimeZone());

        return (new Session($start, $this->offering))->setEnd($end);
    }

    /** @return Session[] Existing dates only, with no recurrence materialization. */
    public function storedUpcoming(int $count): array
    {
        $now = new DateTime('now', new DateTimeZone('UTC'));
        $records = $this->records($now, $count, self::ONGOING_OR_UPCOMING, false, null, false);
        return $this->collection($this->convert($records));
    }

    public function upcoming(DateTime $after, int $count = 20): array
    {
        // DB Records
        $records = $this->records($after, $count);

        // Convert DB Records to Array of DateTime Objects
        $sessions = $this->convert($records);

        // Convert PHP DateTime[] to Session[]
        return $this->collection($sessions);
    }

    public function ongoing(DateTime $now, int $count = 20): array
    {
        // DB Records
        $records = $this->records($now, $count, self::ONGOING);

        // Convert DB Records to Array of DateTime Objects
        $sessions = $this->convert($records);

        // Convert PHP DateTime[] to Session[]
        return $this->collection($sessions);
    }

    public function ongoingOrUpcoming(DateTime $now, int $count = 20): array
    {
        // DB Records
        $records = $this->records($now, $count, self::ONGOING_OR_UPCOMING);

        // Convert DB Records to Array of DateTime Objects
        $sessions = $this->convert($records);

        // Convert PHP DateTime[] to Session[]
        return $this->collection($sessions);
    }

    public function past(DateTime $before, int $count = 20): array
    {
        // DB Records
        $records = $this->records($before, $count, self::PAST);

        // Convert DB Records to Array of DateTime Objects
        $sessions = $this->convert($records);

        // Convert PHP DateTime[] to Session[]
        return $this->collection($sessions);
    }

    public function availableForBooking(int $count = 20): array
    {
        // Timezone
        $UTC = new DateTimeZone('UTC');

        // Now
        $now = new DateTime('now', $UTC);

        // Requested Session
        $requested = $this->requested();

        // Display Requested Session
        if ($requested && $requested->getStart()->setTimezone($UTC) > $now) $now = $requested->getStart();

        $sessions = $this->ongoingOrUpcoming($now, $this->availabilityFetchCount($count));

        return $this->availableSessions($sessions, $count);
    }

    public function availableUniqueDates(int $count = 20): array
    {
        // Timezone
        $UTC = new DateTimeZone('UTC');

        // Now
        $now = new DateTime('now', $UTC);

        // Requested Session
        $requested = $this->requested();

        // Display Requested Session
        if ($requested && $requested->getStart()->setTimezone($UTC) > $now) $now = $requested->getStart();

        $sessions = $this->ongoingOrUpcoming($now, $this->availabilityFetchCount($count));
        $sessions = $this->availableSessions($sessions);

        return array_slice($this->uniqueDateSessions($sessions), 0, $count);
    }

    public function upcomingUniqueDates(int $count = 20): array
    {
        // Timezone
        $UTC = new DateTimeZone('UTC');

        // Now
        $now = new DateTime('now', $UTC);

        // Requested Session
        $requested = $this->requested();

        // Display Requested Session
        if ($requested && $requested->getStart()->setTimezone($UTC) > $now) $now = $requested->getStart();

        $sessions = $this->ongoingOrUpcoming($now, $this->availabilityFetchCount($count));

        return array_slice($this->uniqueDateSessions($sessions), 0, $count);
    }

    public function day(DateTime $date, bool $available_only = true): array
    {
        // Tomorrow
        $tomorrow = clone $date;
        $tomorrow->add(new DateInterval('P1D'));

        // DB Records
        $records = $this->records($date, 10000, self::DAY, false, $tomorrow);

        // Convert DB Records to Array of DateTime Objects
        $sessions = $this->convert($records);

        // Convert PHP DateTime[] to Session[]
        $sessions = $this->collection($sessions);

        return $available_only ? $this->availableSessions($sessions) : $sessions;
    }

    public function range(DateTime $start, DateTime $end, bool $available_only = true): array
    {
        $UTC = new DateTimeZone('UTC');
        $start_utc = (clone $start)->setTimezone($UTC);
        $end_utc = (clone $end)->setTimezone($UTC);

        if ($this->offering->meta_get(IntradaySchedule::META, null) !== null)
        {
            $until = DateTimeImmutable::createFromMutable($end_utc);
            $covered = IntradaySchedule::materialize($this->offering, DateTimeImmutable::createFromMutable($start_utc),
                $until, Schedule::INTRADAY_LIMIT, 'window', microtime(true) + 1.5);
            if (!$covered || $covered < $until) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }
        else $this->ensureScheduleCovers($end_utc);

        $db = new Db();
        $sql = $db->prepare(
            "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
            FROM `#__daytidy_sessions`
            WHERE `offering_id` = %d
            AND `starts_at_utc` >= %s
            AND `starts_at_utc` < %s
            ORDER BY `starts_at_utc` ASC",
            $this->offering->id(),
            $start_utc->format('Y-m-d H:i:s'),
            $end_utc->format('Y-m-d H:i:s')
        );

        $sessions = $this->collection($this->convert($db->select($sql, 'loadObjectList')));

        return $available_only ? $this->availableSessions($sessions) : $sessions;
    }

    /**
     * A bounded public search may only advance through materialized recurrence.
     * Returns the first possibly unmaterialized instant, or the requested upper bound.
     */
    public function searchCoverage(DateTimeImmutable $from, DateTimeImmutable $until, float $deadline): DateTimeImmutable
    {
        if ($this->offering->meta_get(IntradaySchedule::META, null) !== null)
        {
            if (microtime(true) >= $deadline) return $from;
            return IntradaySchedule::materialize($this->offering, $from, $until, 500, 'window', $deadline) ?? $from;
        }

        $frequency = (string) $this->offering->meta_get('daytidy_freq', RepeatTypes::CUSTOM);
        if ($frequency === RepeatTypes::CUSTOM || $this->search_schedule_exhausted
            || trim((string) $this->offering->meta_get('daytidy_recurrence_rule', '')) === '') return $until;

        $schedule_until = $this->scheduleUntil();
        $target = $schedule_until && $schedule_until < $until ? $schedule_until : $until;
        $scheduled = $this->scheduledUntil();
        while (!$scheduled || $scheduled < $target)
        {
            if ($scheduled && $scheduled >= $from)
                return DateTimeImmutable::createFromMutable($scheduled)->modify('+1 second');
            if ($this->search_schedule_appends >= self::SCHEDULE_APPEND_ATTEMPTS || microtime(true) >= $deadline)
                return $from;

            $this->search_schedule_appends++;
            $generated = (new SessionScheduler())->extend($this->offering, SessionScheduler::getMaximum($frequency));
            if ($generated === false)
            {
                $this->search_schedule_exhausted = true;
                return $until;
            }

            $updated = $this->scheduledUntil();
            if ($generated === null || !$updated || ($scheduled && $updated <= $scheduled))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $scheduled = $updated;
        }

        return $until;
    }

    /** @return Session[] */
    public function searchBatch(DateTimeImmutable $from, DateTimeImmutable $until, int $limit, bool $readOnly = false): array
    {
        if ($readOnly && ($index = IntradaySchedule::read($this->offering)))
        {
            $zone = $this->offering->getTimeZone();
            $utc = new DateTimeZone('UTC');
            return $this->collection(array_map(static fn(array $range): array => [
                'start' => (new DateTime($range[0], $utc))->setTimezone($zone),
                'end' => (new DateTime($range[1], $utc))->setTimezone($zone),
            ], $index->upcoming($from->format('Y-m-d H:i:s'), $until->format('Y-m-d H:i:s'), $limit)));
        }

        $db = new Db();
        $visible = $readOnly ? '' : 'AND `visible` = 1';
        $records = $db->getResults($db->prepare(
            "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
            FROM `#__daytidy_sessions`
            WHERE `offering_id` = %d $visible AND `starts_at_utc` >= %s AND `starts_at_utc` < %s
            ORDER BY `starts_at_utc` ASC, `id` ASC LIMIT %d",
            $this->offering->id(), $from->format('Y-m-d H:i:s'), $until->format('Y-m-d H:i:s'), $limit
        ));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        return $this->collection($this->convert($records));
    }

    /**
     * @param Session[] $sessions
     * @return Session[]
     */
    private function availableSessions(array $sessions, ?int $limit = null): array
    {
        if (!($this->offering instanceof Offering)) return $limit === null ? $sessions : array_slice($sessions, 0, $limit);
        if ($limit !== null && $limit <= 0) return [];

        $offering = $this->offering;
        $engine = AvailabilityEngine::snapshot();
        $engine->primeSessions($offering, $sessions);

        $available = [];
        foreach ($sessions as $session)
        {
            if (!$engine->sessionHasAvailableOption($offering, $session)) continue;

            $available[] = $session;
            if ($limit !== null && count($available) >= $limit) break;
        }

        return $available;
    }

    /**
     * @param Session[] $sessions
     * @return Session[]
     */
    private function uniqueDateSessions(array $sessions): array
    {
        $unique = [];
        foreach ($sessions as $session)
        {
            $date = $session->startDate('Y-m-d');
            if (!isset($unique[$date])) $unique[$date] = $session;
        }

        return array_values($unique);
    }

    private function availabilityFetchCount(int $count): int
    {
        return max($count, min(500, $count * 20));
    }

    /**
     * Convert PHP DateTime to Session Object
     *
     * @param mixed[] $sessions
     * @return Session[]
     */
    public function collection(array $sessions): array
    {
        return Utils::map($sessions, function ($session)
        {
            // Custom frequency with certain start and end
            if (Arr::isset($session, 'start') && Arr::isset($session, 'end'))
            {
                return (new Session($session['start'], $this->offering))->setEnd($session['end']);
            }

            // A normal recurring frequency
            return new Session($session, $this->offering);
        });
    }

    /**
     * Get Session Records from Database
     *
     * @param DateTime $start
     * @param int $count
     * @param string $type
     * @param bool $distinct
     * @param ?DateTime $end
     * @return mixed[]
     */
    private function records(
        DateTime  $start,
        int       $count = 20,
        string    $type = self::UPCOMING,
        bool      $distinct = false,
        ?DateTime $end = null,
        bool $materialize = true
    ): array
    {
        if ($materialize && $this->offering->meta_get(IntradaySchedule::META, null) !== null)
        {
            $from = DateTimeImmutable::createFromMutable($start);
            $until = $end ? DateTimeImmutable::createFromMutable($end) : null;
            if ($type === self::UPCOMING) $from = $from->modify('+1 second');
            IntradaySchedule::materialize($this->offering, $from, $until, min($count, Schedule::INTRADAY_LIMIT),
                $type === self::DAY ? 'window' : $type);
        }
        else if ($materialize && $type !== self::PAST) $this->ensureScheduleCovers($end ?: $start);

        // Database
        $db = new Db();

        // Past Query
        if ($type === self::PAST)
        {
            $sql = $db->prepare(
                "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
                FROM `#__daytidy_sessions`
                WHERE `offering_id` = %d
                AND `ends_at_utc` < %s
                " . ($distinct ? 'GROUP BY DATE(`starts_at`)' : '') . "
                ORDER BY `ends_at_utc` DESC
                LIMIT %d",
                $this->offering->id(),
                $start->format('Y-m-d H:i:s'),
                $count
            );
        }
        // Ongoing Query
        else if ($type === self::ONGOING)
        {
            $sql = $db->prepare(
                "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
                FROM `#__daytidy_sessions`
                WHERE `offering_id` = %d
                AND `starts_at_utc` <= %s
                AND `ends_at_utc` > %s
                " . ($distinct ? 'GROUP BY DATE(`starts_at`)' : '') . "
                ORDER BY `starts_at_utc` ASC
                LIMIT %d",
                $this->offering->id(),
                $start->format('Y-m-d H:i:s'),
                $start->format('Y-m-d H:i:s'),
                $count
            );
        }
        // Ongoing Or Upcoming Query
        else if ($type === self::ONGOING_OR_UPCOMING)
        {
            $sql = $db->prepare(
                "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
                FROM `#__daytidy_sessions`
                WHERE `offering_id` = %d
                AND (
                    (
                        `starts_at_utc` <= %s
                        AND `ends_at_utc` > %s
                    )
                    OR `starts_at_utc` > %s
                )
                " . ($distinct ? 'GROUP BY DATE(`starts_at`)' : '') . "
                ORDER BY `starts_at_utc` ASC
                LIMIT %d",
                $this->offering->id(),
                $start->format('Y-m-d H:i:s'),
                $start->format('Y-m-d H:i:s'),
                $start->format('Y-m-d H:i:s'),
                $count
            );
        }
        else if ($type === self::DAY)
        {
            $sql = $db->prepare(
                "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
                FROM `#__daytidy_sessions`
                WHERE `offering_id` = %d
                AND `starts_at` >= %s
                AND `ends_at` < %s
                ORDER BY `starts_at_utc` ASC
                LIMIT %d",
                $this->offering->id(),
                $start->format('Y-m-d H:i:s'),
                $end->format('Y-m-d H:i:s'),
                $count
            );
        }
        // Upcoming Query
        else
        {
            $sql = $db->prepare(
                "SELECT `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
                FROM `#__daytidy_sessions`
                WHERE `offering_id` = %d
                AND `starts_at_utc` > %s
                " . ($distinct ? 'GROUP BY DATE(`starts_at`)' : '') . "
                ORDER BY `starts_at_utc` ASC
                LIMIT %d",
                $this->offering->id(),
                $start->format('Y-m-d H:i:s'),
                $count
            );
        }

        // DB Records
        return $db->select($sql);
    }

    private function ensureScheduleCovers(DateTime $date): void
    {
        $frequency = (string) $this->offering->meta_get('daytidy_freq', RepeatTypes::CUSTOM);
        if ($frequency === RepeatTypes::CUSTOM) return;

        $rfc = trim((string) $this->offering->meta_get('daytidy_recurrence_rule', ''));
        if ($rfc === '') return;

        $UTC = new DateTimeZone('UTC');
        $target = (clone $date)->setTimezone($UTC);
        $target->add(new DateInterval('P' . self::SCHEDULE_LOOKAHEAD_DAYS . 'D'));

        $schedule_until = $this->scheduleUntil();
        if ($schedule_until && $schedule_until < (clone $date)->setTimezone($UTC)) return;
        if ($schedule_until && $schedule_until < $target) $target = $schedule_until;

        $scheduler = new SessionScheduler();
        $maximum = SessionScheduler::getMaximum($frequency);

        for ($attempt = 0; $attempt < self::SCHEDULE_APPEND_ATTEMPTS; $attempt++)
        {
            $scheduled_until = $this->scheduledUntil();
            if ($scheduled_until && $scheduled_until >= $target) return;

            try
            {
                $scheduler->append($this->offering, $maximum);
            }
            catch (Exception $e)
            {
                return;
            }

            $updated_until = $this->scheduledUntil();
            if (!$updated_until) return;
            if ($scheduled_until && $updated_until <= $scheduled_until) return;
        }
    }

    private function scheduledUntil(): ?DateTime
    {
        $until = trim((string) $this->offering->meta_get('daytidy_sessions_generated_until', ''));
        if ($until === '') return null;

        try
        {
            return new DateTime($until, new DateTimeZone('UTC'));
        }
        catch (Exception $e)
        {
            return null;
        }
    }

    private function scheduleUntil(): ?DateTime
    {
        $until = trim((string) $this->offering->meta_get('daytidy_schedule_until', ''));
        if ($until === '') return null;

        try
        {
            return (new DateTime($until, $this->offering->getTimeZone()))
                ->setTimezone(new DateTimeZone('UTC'));
        }
        catch (Exception $e)
        {
            return null;
        }
    }

    /**
     * @param mixed[] $records
     * @return mixed[]
     */
    abstract public function convert(array $records): array;
}
