<?php
namespace DayTidy\SchedulePicker;

use DayTidy\Entities\Offering;
use DayTidy\Db;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\Recurrence\IntradaySchedule;
use DayTidy\Sessions\Session;
use DateTime;
use DateTimeZone;
use Exception;
use Webilia\WP\Formats\DateTime as DateTimeFormat;

class Availability
{
    private const FIRST_SESSION_LOOKAHEAD_BATCH = 500;
    private const FIRST_SESSION_LOOKAHEAD_LIMIT = 2500;

    private Offering $offering;

    /** @var array<int, int> */
    private array $options;

    private bool $available_only;
    private AvailabilityEngine $engine;
    private DateTime $now;
    /** @var callable|null */
    private $candidate_filter;
    /** @var array<string, Session|null> */
    private array $first_sessions = [];

    /**
     * @param array<int, int> $options
     */
    public function __construct(
        Offering $offering,
        array $options = [],
        bool $available_only = true,
        ?AvailabilityEngine $engine = null,
        ?callable $candidate_filter = null
    )
    {
        $this->candidate_filter = $candidate_filter;
        $this->offering = $offering;
        $this->options = $options;
        $this->available_only = $available_only;
        $this->engine = $engine ?? AvailabilityEngine::snapshot();
        $this->now = new DateTime('now', new DateTimeZone('UTC'));
    }

    /**
     * @return Session[]
     */
    public function month(DateTime $start, DateTime $end): array
    {
        $sessions = $this->offering->getRangeSessions($start, $end, false);
        $now = time();
        $sessions = array_values(array_filter($sessions, static function(Session $session) use ($now): bool
        {
            return $session->getEnd()->getTimestamp() > $now;
        }));

        return $this->filterSessions($sessions);
    }

    public function first(?DateTime $starts_at_or_after = null): ?Session
    {
        $key = $starts_at_or_after
            ? (clone $starts_at_or_after)->setTimezone(new DateTimeZone('UTC'))->format(DateTimeFormat::tech()) : '';
        if (array_key_exists($key, $this->first_sessions)) return $this->first_sessions[$key];

        $cursor_start = null;
        $cursor_id = 0;
        $scanned = 0;
        $primed_after_empty_page = false;

        $this->primeFirstCandidates($starts_at_or_after);

        do
        {
            $remaining = self::FIRST_SESSION_LOOKAHEAD_LIMIT - $scanned;
            if ($remaining <= 0) break;

            $records = $this->firstCandidatePage(
                $cursor_start,
                $cursor_id,
                $starts_at_or_after,
                min(self::FIRST_SESSION_LOOKAHEAD_BATCH, $remaining)
            );

            if (!count($records))
            {
                if ($cursor_start === null || $primed_after_empty_page) break;

                $this->primeFirstCandidates($this->dateAfterCursor($cursor_start));
                $primed_after_empty_page = true;
                continue;
            }

            $primed_after_empty_page = false;
            $scanned += count($records);

            $candidates = $this->sessionsFromRecords($records);
            $candidates = $this->filterSessions($candidates, 1);

            if (count($candidates)) return $this->first_sessions[$key] = $candidates[0];

            $last = end($records);
            $cursor_start = (string) ($last->starts_at_utc ?? '');
            $cursor_id = absint($last->id ?? 0);
            if ($cursor_start === '' || $cursor_id <= 0) break;
        }
        while (true);

        return $this->first_sessions[$key] = null;
    }

    private function primeFirstCandidates(?DateTime $starts_at_or_after): void
    {
        $UTC = new DateTimeZone('UTC');
        $now = clone $this->now;
        $probe = $starts_at_or_after ? (clone $starts_at_or_after)->setTimezone($UTC) : $now;
        if ($probe < $now) $probe = $now;

        try
        {
            if ($this->offering->meta_get(IntradaySchedule::META, null) !== null)
                IntradaySchedule::materialize($this->offering, \DateTimeImmutable::createFromMutable($probe),
                    null, self::FIRST_SESSION_LOOKAHEAD_LIMIT, 'ongoing_or_upcoming');
            else $this->offering->sessions()->ongoingOrUpcoming($probe, 1);
        }
        catch (Exception $e)
        {
            return;
        }
    }

    private function dateAfterCursor(string $cursor_start): DateTime
    {
        $date = new DateTime($cursor_start, new DateTimeZone('UTC'));
        $date->modify('+1 second');

        return $date;
    }

    /**
     * @return object[]
     */
    private function firstCandidatePage(
        ?string $cursor_start,
        int $cursor_id,
        ?DateTime $starts_at_or_after,
        int $limit
    ): array
    {
        $UTC = new DateTimeZone('UTC');
        $now = clone $this->now;
        $where = [
            '`offering_id` = %d',
            "((`starts_at_utc` <= %s AND `ends_at_utc` > %s) OR `starts_at_utc` > %s)",
        ];
        $values = [
            $this->offering->id(),
            $now->format(DateTimeFormat::tech()),
            $now->format(DateTimeFormat::tech()),
            $now->format(DateTimeFormat::tech()),
        ];

        if ($starts_at_or_after)
        {
            $starts_at_or_after_utc = (clone $starts_at_or_after)->setTimezone($UTC);
            $where[] = '`starts_at_utc` >= %s';
            $values[] = $starts_at_or_after_utc->format(DateTimeFormat::tech());
        }

        if ($cursor_start !== null)
        {
            $where[] = '(`starts_at_utc` > %s OR (`starts_at_utc` = %s AND `id` > %d))';
            $values[] = $cursor_start;
            $values[] = $cursor_start;
            $values[] = $cursor_id;
        }

        $values[] = $limit;

        $db = new Db();
        $sql = $db->prepare(
            "SELECT `id`, `starts_at`, `ends_at`, `starts_at_utc`, `ends_at_utc`
            FROM `#__daytidy_sessions`
            WHERE " . implode(' AND ', $where) . "
            ORDER BY `starts_at_utc` ASC, `id` ASC
            LIMIT %d",
            $values
        );

        return $db->getResults($sql);
    }

    /**
     * @param object[] $records
     * @return Session[]
     */
    private function sessionsFromRecords(array $records): array
    {
        $sessions = [];
        $timezone = $this->offering->getTimeZone();

        foreach ($records as $record)
        {
            $start = Session::recordTime($record, 'starts_at', $timezone);
            $end = Session::recordTime($record, 'ends_at', $timezone);
            $sessions[] = (new Session($start, $this->offering))->setEnd($end);
        }

        return $sessions;
    }

    /**
     * @param Session[] $sessions
     * @return Session[]
     */
    private function filterSessions(array $sessions, ?int $limit = null): array
    {
        if (!$this->candidate_filter && !$this->available_only && !count($this->options)) return $limit === null ? $sessions : array_slice($sessions, 0, $limit);
        $this->engine->primeSessions($this->offering, $sessions);
        $UTC = new DateTimeZone('UTC');
        $available = [];
        foreach ($sessions as $session)
        {
            if (count($this->options))
            {
                $datetime = $session->startDateTime(DateTimeFormat::tech(), $UTC);
                foreach ($this->options as $option_id => $quantity)
                {
                    $option = $this->offering->getOptions()->setSessions([$datetime])->get((int) $option_id);
                    if (!$option) continue 2;
                    $option->setAvailabilityEngine($this->engine);
                    if ($option->isUnavailable((int) $quantity)) continue 2;
                }
            }
            else if ($this->available_only && !$this->engine->sessionHasAvailableOption($this->offering, $session)) continue;

            if ($this->candidate_filter && !($this->candidate_filter)($session)) continue;
            $available[] = $session;
            if ($limit !== null && count($available) >= $limit) break;
        }

        return $available;
    }

    public function hasSessionsAfter(DateTime $date): bool
    {
        $UTC = new DateTimeZone('UTC');
        $after = (clone $date)->setTimezone($UTC);
        $db = new Db();
        $sql = $db->prepare(
            "SELECT 1 FROM `#__daytidy_sessions`
            WHERE `offering_id` = %d AND `starts_at_utc` >= %s
            LIMIT 1",
            $this->offering->id(),
            $after->format('Y-m-d H:i:s')
        );

        return (bool) $db->getVar($sql);
    }
}
