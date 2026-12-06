<?php

namespace DayTidy\Booking;

use DayTidy\Application\ServiceError;
use DayTidy\Db;

/** Supplemental resources inherit their appointment line's time, hold, and status. */
final class SupplementalAllocations
{
    public const TABLE = 'daytidy_booking_resources';
    private Db $db;

    public function __construct(Db $db)
    {
        $this->db = $db;
    }

    /** @param list<int> $resources */
    public function replace(int $line, array $resources): void
    {
        $stored = $this->db->getCol($this->db->prepare(
            'SELECT resource_id FROM #__daytidy_booking_resources WHERE line_id=%d ORDER BY resource_id', $line
        ));
        if ($this->db->wpdb()->last_error) throw new ServiceError('temporarily_unavailable');
        $stored = array_map('intval', $stored);
        sort($resources, SORT_NUMERIC);
        if ($stored === $resources) return;
        if ($stored && $this->db->delete(self::TABLE, ['line_id' => $line]) === false)
            throw new ServiceError('temporarily_unavailable');
        foreach ($resources as $resource)
            if (!$this->db->insert(self::TABLE, ['line_id' => $line, 'resource_id' => $resource], ['%d', '%d']))
                throw new ServiceError('temporarily_unavailable');
    }

    /** @param list<int> $keep */
    public function deleteForBooking(int $booking, array $keep = []): void
    {
        $where = $keep ? 'AND l.id NOT IN (' . implode(',', array_fill(0, count($keep), '%d')) . ')' : '';
        if ($this->db->query($this->db->prepare(
            "DELETE a FROM #__daytidy_booking_resources a
             INNER JOIN #__daytidy_booking_lines l ON l.id=a.line_id WHERE l.booking_post_id=%d $where",
            array_merge([$booking], $keep)
        )) === false) throw new ServiceError('temporarily_unavailable');
    }

    /** @param list<int> $resources */
    public function capacityQuery(array $resources, string $from, string $until, int $exclude = 0): string
    {
        $slots = implode(',', array_fill(0, count($resources), '%d'));
        $capacity = Records::ACTIVE_CAPACITY;
        $range = 'AND l.session_starts_at<%s AND l.session_ends_at>%s AND l.booking_post_id<>%d';
        $args = array_merge($resources, [$until, $from, $exclude]);
        return $this->db->prepare(
            "SELECT l.resource_id,l.booking_post_id,l.resource_units,l.session_starts_at,l.session_ends_at
             FROM #__daytidy_booking_lines l WHERE l.resource_id IN ($slots) AND $capacity $range
             UNION ALL
             SELECT a.resource_id,l.booking_post_id,1 AS resource_units,l.session_starts_at,l.session_ends_at
             FROM #__daytidy_booking_resources a INNER JOIN #__daytidy_booking_lines l ON l.id=a.line_id
             WHERE a.resource_id IN ($slots) AND $capacity $range",
            array_merge($args, $args)
        );
    }
}
