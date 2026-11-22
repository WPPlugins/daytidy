<?php

namespace DayTidy\Application;

use DateTimeImmutable;
use DateTimeZone;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\Db;
use DayTidy\Entities\Booking;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Render\Price;
use DayTidy\Reports\Repository;

final class OwnerQueries
{
    // The booking post uses alias p and the booking line uses alias l.
    public const BOOKING_LINE_VISIBILITY = "p.post_type = %s AND p.post_status IN ('publish', 'pending', 'draft', 'future', 'private')
        AND l.status IN ('publish', 'pending', 'draft', 'future', 'private')";

    public function schedule(OwnerAccess $access, TimeRange $range, ?int $offering_id = null, ?int $resource_id = null, int $limit = 20, int $after_line = 0): OwnerSchedule
    {
        $this->assertSite($access);
        $access->assertScheduleRead();
        Page::validateLimit($limit);
        if ($after_line < 0) throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $db = new Db();
        [$where, $args] = $this->scopedLines($access, $range, $offering_id, $resource_id, true);
        $line_table = $db->table('daytidy_booking_lines');
        $cursor = '';
        if ($after_line)
        {
            $position = $db->getRow($db->prepare(
                "SELECT l.id, COALESCE(l.session_visible_starts_at, l.session_starts_at) AS starts_at
                FROM {$line_table} l INNER JOIN `#__posts` p ON p.ID = l.booking_post_id
                WHERE {$where} AND l.id = %d",
                array_merge($args, [$after_line])
            ), ARRAY_A);
            $this->checkQuery($db);
            if (!$position) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $cursor = ' AND (COALESCE(l.session_visible_starts_at, l.session_starts_at), l.id) > (%s, %d)';
            $args[] = $position['starts_at'];
            $args[] = $after_line;
        }

        $args[] = $limit + 1;
        $rows = $db->getResults($db->prepare(
            "SELECT l.id, l.booking_post_id, l.offering_id, l.resource_id, l.booking_status, l.payment_status,
                COALESCE(l.session_visible_starts_at, l.session_starts_at) AS starts_at,
                COALESCE(l.session_visible_ends_at, l.session_ends_at) AS ends_at
            FROM {$line_table} l INNER JOIN `#__posts` p ON p.ID = l.booking_post_id
            WHERE {$where}{$cursor}
            ORDER BY starts_at ASC, l.id ASC LIMIT %d",
            $args
        ), ARRAY_A);
        $this->checkQuery($db);

        $items = [];
        $utc = new DateTimeZone('UTC');
        foreach (array_slice($rows, 0, $limit) as $row)
        {
            $booking = new Booking((int) $row['booking_post_id']);
            $offering = $booking->offering();
            $item = [
                'booking_id' => $booking->id(),
                'reference' => $booking->refId(),
                'offering_id' => (int) $row['offering_id'],
                'starts_at' => BookingSelection::timestamp(new DateTimeImmutable($row['starts_at'], $utc)),
                'ends_at' => BookingSelection::timestamp(new DateTimeImmutable($row['ends_at'], $utc)),
                'timezone' => ($offering ? $offering->getTimeZone() : $range->timezone())->getName(),
                'booking_status' => $this->bookingStatus($row['booking_status']),
                'payment_status' => PaymentStatus::normalize((string) $row['payment_status']),
            ];
            if ((int) $row['resource_id'] > 0) $item['resource_id'] = (int) $row['resource_id'];
            $items[] = $item;
        }

        return new OwnerSchedule($range, new Page($items, count($rows) > $limit ? (string) $rows[$limit - 1]['id'] : null));
    }

    /** @return array<string, mixed> */
    public function report(OwnerAccess $access, TimeRange $range, ?int $offering_id = null, ?int $resource_id = null): array
    {
        $this->assertSite($access);
        $access->assertReportRead();
        $db = new Db();
        [$where, $args] = $this->scopedLines($access, $range, $offering_id, $resource_id, false);
        $line_table = $db->table('daytidy_booking_lines');
        $rows = $db->getResults($db->prepare(
            "SELECT DISTINCT l.booking_post_id, l.booking_status, l.payment_status
            FROM {$line_table} l INNER JOIN `#__posts` p ON p.ID = l.booking_post_id
            WHERE {$where} ORDER BY l.booking_post_id",
            $args
        ), ARRAY_A);
        $this->checkQuery($db);

        $booking_counts = array_fill_keys(BookingStatus::all(), 0);
        $payment_counts = array_fill_keys(PaymentStatus::all(), 0);
        $ids = [];
        foreach ($rows as $row)
        {
            $id = (int) $row['booking_post_id'];
            if (isset($ids[$id])) continue;
            $ids[$id] = $id;
            $booking_counts[$this->bookingStatus($row['booking_status'])]++;
            $payment_counts[PaymentStatus::normalize((string) $row['payment_status'])]++;
        }

        // Money belongs to the whole booking. Every allocation must fit the
        // effective query scope, including an explicit filter inside a broader grant.
        $offering_ids = $this->requested($access->offeringIds(), $offering_id);
        $resource_ids = $this->requested($access->resourceIds(), $resource_id);
        [$offering_scope, $offering_args] = $this->restriction('outside_line.offering_id', $offering_ids);
        [$resource_scope, $resource_args] = $this->restriction('outside_line.resource_id', $resource_ids);
        $financial_ids = $ids;
        if ($ids && ($offering_ids !== null || $resource_ids !== null))
        {
            $financial_ids = $db->getCol($db->prepare(
                "SELECT DISTINCT l.booking_post_id
                FROM {$line_table} l INNER JOIN `#__posts` p ON p.ID = l.booking_post_id
                WHERE {$where} AND NOT EXISTS (
                    SELECT 1 FROM {$line_table} outside_line
                    WHERE outside_line.booking_post_id = l.booking_post_id
                    AND NOT (COALESCE({$offering_scope}, 0) AND COALESCE({$resource_scope}, 0))
                )",
                array_merge($args, $offering_args, $resource_args)
            ));
            $this->checkQuery($db);
        }

        $revenue = [];
        $totals = (new Repository($db))->revenue(array_map('intval', array_values($financial_ids)));
        foreach ($totals['by_currency'] as $row)
        {
            $currency = $row['currency'];
            $revenue[$currency] = [
                'currency' => $currency,
                'paid_total' => Price::value($row['payable'], $currency),
                'refunded_total' => Price::value($row['refunds'], $currency),
                'net_total' => Price::value($row['net'], $currency),
            ];
        }

        ksort($revenue);

        return $range->toArray() + [
            'booking_count' => count($ids),
            'booking_status_counts' => $booking_counts,
            'payment_status_counts' => $payment_counts,
            'revenue' => array_values($revenue),
        ];
    }

    private function bookingStatus(?string $status): string
    {
        return BookingStatus::valid((string) $status) ? (string) $status : BookingStatus::PENDING;
    }

    private function assertSite(OwnerAccess $access): void
    {
        if ($access->blogId() !== (int) get_current_blog_id())
            throw new ServiceError(ServiceError::FORBIDDEN);
    }

    /** @return array{0: string, 1: list<int|string>} */
    private function scopedLines(OwnerAccess $access, TimeRange $range, ?int $offering_id, ?int $resource_id, bool $overlap): array
    {
        $from = $range->from()->format('Y-m-d H:i:s');
        $until = $range->until()->format('Y-m-d H:i:s');
        $start_column = 'COALESCE(l.session_visible_starts_at, l.session_starts_at)';
        $end_column = 'COALESCE(l.session_visible_ends_at, l.session_ends_at)';
        $from_clause = $overlap ? "{$end_column} > %s" : "{$start_column} >= %s";
        [$offering_scope, $offering_args] = $this->restriction('l.offering_id', $this->requested($access->offeringIds(), $offering_id));
        [$resource_scope, $resource_args] = $this->restriction('l.resource_id', $this->requested($access->resourceIds(), $resource_id));

        return [
            self::BOOKING_LINE_VISIBILITY . " AND {$from_clause} AND {$start_column} < %s AND {$offering_scope} AND {$resource_scope}",
            array_merge([BookingPost::PT, $from, $until], $offering_args, $resource_args),
        ];
    }

    /**
     * @param int[]|null $allowed
     * @return int[]|null
     */
    private function requested(?array $allowed, ?int $requested): ?array
    {
        if ($requested === null) return $allowed;
        if ($requested < 1) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        if ($allowed !== null && !in_array($requested, $allowed, true))
            throw new ServiceError(ServiceError::FORBIDDEN);

        return [$requested];
    }

    /**
     * @param int[]|null $ids
     * @return array{0: string, 1: int[]}
     */
    private function restriction(string $column, ?array $ids): array
    {
        if ($ids === null) return ['1 = 1', []];
        if (!$ids) return ['1 = 0', []];

        return [$column . ' IN (' . implode(', ', array_fill(0, count($ids), '%d')) . ')', array_values($ids)];
    }

    private function checkQuery(Db $db): void
    {
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }
}
