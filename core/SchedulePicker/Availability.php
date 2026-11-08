<?php
namespace DayTidy\SchedulePicker;

use DayTidy\Entities\Offering;
use DayTidy\Db;
use DayTidy\Resources\AvailabilityEngine;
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

    /**
     * @param array<int, int> $options
     */
    public function __construct(Offering $offering, array $options = [], bool $available_only = true)
    {
        $this->offering = $offering;
        $this->options = $options;
        $this->available_only = $available_only;
    }

    /**
     * @return Session[]
     */
    public function month(DateTime $start, DateTime $end): array
    {
        $sessions = $this->offering->getRangeSessions($start, $end, $this->available_only);
        $now = time();
        $sessions = array_values(array_filter($sessions, static function(Session $session) use ($now): bool
        {
            return $session->getEnd()->getTimestamp() > $now;
        }));

        return $this->filterOptions($sessions);
    }

    public function first(?DateTime $starts_at_or_after = null): ?Session
    {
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
            $candidates = $this->filterAvailability($candidates);
            $candidates = $this->filterOptions($candidates);

            if (count($candidates)) return $candidates[0];

            $last = end($records);
            $cursor_start = (string) ($last->starts_at_utc ?? '');
            $cursor_id = absint($last->id ?? 0);
            if ($cursor_start === '' || $cursor_id <= 0) break;
        }
        while (true);

        return null;
    }

    private function primeFirstCandidates(?DateTime $starts_at_or_after): void
    {
        $UTC = new DateTimeZone('UTC');
        $now = new DateTime('now', $UTC);
        $probe = $starts_at_or_after ? (clone $starts_at_or_after)->setTimezone($UTC) : $now;
        if ($probe < $now) $probe = $now;

        try
        {
            $this->offering->sessions()->ongoingOrUpcoming($probe, 1);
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
        $now = new DateTime('now', $UTC);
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
            "SELECT `id`, `starts_at`, `ends_at`, `starts_at_utc`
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
            $start = new DateTime((string) ($record->starts_at ?? ''), $timezone);
            $end = new DateTime((string) ($record->ends_at ?? ''), $timezone);
            $sessions[] = (new Session($start, $this->offering))->setEnd($end);
        }

        return $sessions;
    }

    /**
     * @param Session[] $sessions
     * @return Session[]
     */
    private function filterAvailability(array $sessions): array
    {
        if (!$this->available_only) return $sessions;

        $engine = new AvailabilityEngine();

        return array_values(array_filter($sessions, function(Session $session) use ($engine): bool
        {
            return $engine->sessionHasAvailableOption($this->offering, $session);
        }));
    }

    /**
     * @param Session[] $sessions
     * @return Session[]
     */
    private function filterOptions(array $sessions): array
    {
        if (!count($this->options)) return $sessions;

        $UTC = new DateTimeZone('UTC');

        return array_values(array_filter($sessions, function(Session $session) use ($UTC): bool
        {
            $datetime = $session->startDateTime(DateTimeFormat::tech(), $UTC);

            foreach ($this->options as $option_id => $quantity)
            {
                $option = $this->offering->getOptions()->setSessions([$datetime])->get((int) $option_id);
                if (!$option || $option->isUnavailable((int) $quantity)) return false;
            }

            return true;
        }));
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
