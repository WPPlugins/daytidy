<?php
namespace DayTidy\Reports;

use DayTidy\Booking\Appointments;
use DayTidy\Booking\DepositPayments;
use DayTidy\Booking\PaymentTransactionLedger;
use DayTidy\Booking\StateService;
use DayTidy\Config;
use DayTidy\Customer;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\DateTime;
use DayTidy\Db;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Modules;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Render\Price;
use DayTidy\Resources\Repository as ResourcesRepository;
use DayTidy\Resources\Resource;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use WP_Post;

class Repository
{
    private const LINE_POST_STATUSES = ['publish', 'pending', 'draft', 'future', 'private'];

    private Db $db;

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?: new Db();
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Filters $filters, bool $include_customers = true): array
    {
        $booking_ids = $this->bookingIds($filters);

        return [
            'filters' => $filters,
            'booking_count' => count($booking_ids),
            'booking_status_counts' => $this->statusCounts($filters, 'booking_status'),
            'payment_status_counts' => $this->statusCounts($filters, 'payment_status'),
            'revenue' => $this->revenue($booking_ids),
            'resources' => $this->resources($filters),
            'coupons_enabled' => Modules::enabled('booking/coupons'),
            'coupons' => Modules::enabled('booking/coupons') ? $this->coupons($booking_ids) : [],
            'customers' => $include_customers ? $this->customers($filters) : [],
        ];
    }

    /**
     * @return int[]
     */
    public function bookingIds(Filters $filters): array
    {
        [$where, $args] = $this->lineWhere($filters);

        return array_map('absint', $this->db->getCol($this->db->prepare(
            "SELECT DISTINCT `booking_post_id`
            FROM `#__daytidy_booking_lines`
            WHERE $where
            ORDER BY `booking_post_id` ASC",
            $args
        )));
    }

    public function bookingCount(Filters $filters): int
    {
        [$where, $args] = $this->lineWhere($filters);

        return absint($this->db->getVar($this->db->prepare(
            "SELECT COUNT(DISTINCT `booking_post_id`)
            FROM `#__daytidy_booking_lines`
            WHERE $where",
            $args
        )));
    }

    public function sessionCount(Filters $filters): int
    {
        [$where, $args] = $this->lineWhere($filters);
        $visible_start = $this->visibleSessionStartSql();
        $visible_end = $this->visibleSessionEndSql();

        return absint($this->db->getVar($this->db->prepare(
            "SELECT COUNT(*)
            FROM (
                SELECT 1
                FROM `#__daytidy_booking_lines`
                WHERE $where
                GROUP BY `booking_post_id`, $visible_start, $visible_end
            ) AS `daytidy_sessions`",
            $args
        )));
    }

    /**
     * Booked sessions per local calendar day, including days without activity.
     *
     * @return array<string, int>
     */
    public function sessionActivity(Filters $filters): array
    {
        if (!$filters->hasDateRange()) return [];

        $days = [];
        $date = new DateTimeImmutable($filters->startDate(), wp_timezone());
        $end = $filters->endDate();
        while ($date->format('Y-m-d') <= $end)
        {
            $days[$date->format('Y-m-d')] = 0;
            $date = $date->modify('+1 day');
        }

        [$where, $args] = $this->lineWhere($filters);
        $visible_start = $this->visibleSessionStartSql();
        $visible_end = $this->visibleSessionEndSql();
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT MIN($visible_start) AS `starts_at`
            FROM `#__daytidy_booking_lines`
            WHERE $where AND `reserves_capacity` = 1
            GROUP BY `booking_post_id`, $visible_start, $visible_end",
            $args
        ), ARRAY_A);

        $utc = new DateTimeZone('UTC');
        foreach ($rows as $row)
        {
            $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', (string) ($row['starts_at'] ?? ''), $utc);
            if (!$start) continue;
            $day = $start->setTimezone(wp_timezone())->format('Y-m-d');
            if (isset($days[$day])) $days[$day]++;
        }

        return $days;
    }

    /**
     * @return array<int, array<string, string|int>>
     */
    public function upcomingSessions(Filters $filters, int $limit = 3, ?string $after_utc = null): array
    {
        [$where, $args] = $this->lineWhere($filters);
        $visible_start = $this->visibleSessionStartSql();
        $visible_end = $this->visibleSessionEndSql();
        $args = array_merge(
            [BookingStatus::PENDING, BookingStatus::CONFIRMED],
            $args,
            [$after_utc ?? current_time('mysql', true), max(1, $limit)]
        );
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT `offering_id`, MIN($visible_start) AS `starts_at`, MIN($visible_end) AS `ends_at`,
                MAX(`booking_status` = %s) AS `has_pending`,
                MAX(`booking_status` = %s) AS `has_confirmed`
            FROM `#__daytidy_booking_lines`
            WHERE $where AND `reserves_capacity` = 1 AND $visible_start >= %s
            GROUP BY `offering_id`, $visible_start, $visible_end
            ORDER BY `starts_at` ASC, `offering_id` ASC
            LIMIT %d",
            $args
        ), ARRAY_A);

        return array_map(static function(array $row): array {
            return [
                'offering_id' => absint($row['offering_id'] ?? 0),
                'starts_at' => (string) ($row['starts_at'] ?? ''),
                'ends_at' => (string) ($row['ends_at'] ?? ''),
                'status' => !empty($row['has_pending']) ? BookingStatus::PENDING : (!empty($row['has_confirmed']) ? BookingStatus::CONFIRMED : BookingStatus::COMPLETED),
            ];
        }, $rows);
    }

    public function upcomingSessionCount(Filters $filters, ?string $after_utc = null): int
    {
        [$where, $args] = $this->lineWhere($filters);
        $visible_start = $this->visibleSessionStartSql();
        $visible_end = $this->visibleSessionEndSql();
        $args[] = $after_utc ?? current_time('mysql', true);

        return absint($this->db->getVar($this->db->prepare(
            "SELECT COUNT(*)
            FROM (
                SELECT 1
                FROM `#__daytidy_booking_lines`
                WHERE $where AND `reserves_capacity` = 1 AND $visible_start >= %s
                GROUP BY `offering_id`, $visible_start, $visible_end
            ) AS `daytidy_upcoming_sessions`",
            $args
        )));
    }

    /**
     * @return array<int, array<string, int>>
     */
    public function topOfferings(Filters $filters, int $limit = 3): array
    {
        [$where, $args] = $this->lineWhere($filters);
        $args[] = max(1, $limit);
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT `offering_id`, COUNT(DISTINCT `booking_post_id`) AS `booking_count`
            FROM `#__daytidy_booking_lines`
            WHERE $where AND `reserves_capacity` = 1 AND `offering_id` > 0
            GROUP BY `offering_id`
            ORDER BY `booking_count` DESC, `offering_id` ASC
            LIMIT %d",
            $args
        ), ARRAY_A);

        return array_map(static function(array $row): array {
            return [
                'offering_id' => absint($row['offering_id'] ?? 0),
                'booking_count' => absint($row['booking_count'] ?? 0),
            ];
        }, $rows);
    }

    /**
     * @return array<int, array<string, string|int|float>>
     */
    public function bookingExportRows(Filters $filters): array
    {
        $rows = [];

        foreach ($this->bookingIds($filters) as $booking_id)
        {
            $row = $this->bookingExportRow($booking_id);
            if ($row) $rows[] = $row;
        }

        /** @var array<int, array<string, string|int|float>> $rows */
        return (array) apply_filters('DayTidy/F__DayTidy/Reports/Repository__bookingExportRows/rows', $rows, $filters);
    }

    /**
     * @return array<int, array<string, string|int>>
     */
    public function customerExportRows(Filters $filters): array
    {
        $rows = [];

        foreach ($this->customerRows($filters) as $row)
        {
            $rows[] = [
                'customer_id' => (int) $row['customer_id'],
                'customer_name' => (string) $row['customer_name'],
                'customer_email' => (string) $row['customer_email'],
                'booking_count' => (int) $row['booking_count'],
                'quantity' => (int) $row['quantity'],
                'first_session' => (string) $row['first_session'],
                'last_session' => (string) $row['last_session'],
            ];
        }

        /** @var array<int, array<string, string|int>> $rows */
        return (array) apply_filters('DayTidy/F__DayTidy/Reports/Repository__customerExportRows/rows', $rows, $filters);
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(Filters $filters, string $column): array
    {
        $column = $column === 'payment_status' ? 'payment_status' : 'booking_status';
        [$where, $args] = $this->lineWhere($filters);
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT `$column` AS `status`, COUNT(DISTINCT `booking_post_id`) AS `total`
            FROM `#__daytidy_booking_lines`
            WHERE $where
            GROUP BY `$column`
            ORDER BY `total` DESC, `$column` ASC",
            $args
        ), ARRAY_A);

        $counts = [];
        foreach ($rows as $row)
        {
            $status = sanitize_key((string) ($row['status'] ?? ''));
            if ($status === '') continue;

            $counts[$status] = absint($row['total'] ?? 0);
        }

        return $counts;
    }

    /**
     * @param int[] $booking_ids
     * @return array<string, mixed>
     */
    public function revenue(array $booking_ids): array
    {
        $totals = [];
        $status_counts = array_fill_keys(PaymentStatus::all(), 0);
        $refunds = $this->refunds($booking_ids);
        $installment_ids = array_filter($booking_ids, static fn(int $id): bool => DepositPayments::terms($id) !== []);
        $installment_history = (new PaymentTransactionLedger($this->db))->histories($installment_ids);

        foreach ($booking_ids as $booking_id)
        {
            $booking = new BookingEntity(absint($booking_id));
            $status = $booking->paymentStatusValue();
            if (!isset($status_counts[$status])) $status_counts[$status] = 0;
            $status_counts[$status]++;

            $transaction = $this->transactionData($booking_id);
            $stored_currency = $transaction['currency'] ?? '';
            $currency = (is_string($stored_currency) ? strtoupper($stored_currency) : '') ?: Config::general()->currency();
            $stored_total = $transaction['total'] ?? null;
            $total = is_numeric($stored_total) ? Price::normalize((float) $stored_total) : 0.0;
            if ($total <= 0) $total = (float) get_post_meta($booking_id, 'daytidy_total', true);
            $payable = $this->payableAmount($transaction, $total);
            $refund = min($payable, (float) ($refunds['amounts'][$booking_id] ?? 0));
            $installment = DepositPayments::amounts($booking_id, $installment_history[$booking_id] ?? []);
            if ($installment)
            {
                $currency = $installment['currency'];
                $payable = $installment['amount_paid'];
                $refund = $installment['amount_refunded'];
            }

            if (!isset($totals[$currency]))
            {
                $totals[$currency] = [
                    'currency' => $currency,
                    'gross' => 0.0,
                    'payable' => 0.0,
                    'refunds' => 0.0,
                    'net' => 0.0,
                ];
            }

            $totals[$currency]['gross'] = Price::normalize((float) $totals[$currency]['gross'] + $total);

            if ($installment || in_array($status, [PaymentStatus::PAID, PaymentStatus::REFUNDED, PaymentStatus::PARTIALLY_REFUNDED], true))
            {
                $totals[$currency]['payable'] = Price::normalize((float) $totals[$currency]['payable'] + $payable);
                $totals[$currency]['refunds'] = Price::normalize((float) $totals[$currency]['refunds'] + $refund);
                $totals[$currency]['net'] = Price::normalize((float) $totals[$currency]['net'] + max(0, $payable - $refund));
            }
        }

        return [
            'by_currency' => array_values($totals),
            'payment_status_counts' => $status_counts,
            'refund_ledger_ready' => (bool) $refunds['ready'],
        ];
    }

    /**
     * @return array<int, array<string, string|int>>
     */
    public function resources(Filters $filters): array
    {
        [$where, $args] = $this->lineWhere($filters);
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT `resource_id`,
                COUNT(DISTINCT `booking_post_id`) AS `booking_count`,
                SUM(`resource_units`) AS `booked_units`,
                SUM(TIMESTAMPDIFF(MINUTE, `session_starts_at`, `session_ends_at`) * GREATEST(`resource_units`, 1)) AS `booked_minutes`
            FROM `#__daytidy_booking_lines`
            WHERE $where
              AND `resource_id` > 0
              AND `resource_units` > 0
              AND `reserves_capacity` = 1
            GROUP BY `resource_id`
            ORDER BY `booked_units` DESC, `booking_count` DESC, `resource_id` ASC
            LIMIT 20",
            $args
        ), ARRAY_A);

        $repository = new ResourcesRepository($this->db);
        $results = [];

        foreach ($rows as $row)
        {
            $resource_id = absint($row['resource_id'] ?? 0);
            $resource = $repository->resource($resource_id);

            $results[] = [
                'resource_id' => $resource_id,
                // translators: Placeholder values.
                'resource_name' => $resource instanceof Resource ? $resource->name() : sprintf(__('Resource #%d', 'daytidy'), $resource_id),
                'booking_count' => absint($row['booking_count'] ?? 0),
                'booked_units' => absint($row['booked_units'] ?? 0),
                'booked_minutes' => absint($row['booked_minutes'] ?? 0),
            ];
        }

        return $results;
    }

    /**
     * @param int[] $booking_ids
     * @return array<int, array<string, string|int>>
     */
    public function coupons(array $booking_ids): array
    {
        $counts = [];

        foreach ($booking_ids as $booking_id)
        {
            $code = trim((string) get_post_meta($booking_id, 'daytidy_coupon', true));
            if ($code === '') continue;

            if (!isset($counts[$code])) $counts[$code] = 0;
            $counts[$code]++;
        }

        arsort($counts);

        $rows = [];
        foreach ($counts as $code => $count)
        {
            $rows[] = [
                'code' => (string) $code,
                'usage' => absint($count),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, string|int>>
     */
    public function customers(Filters $filters): array
    {
        return $this->customerRows($filters, 50);
    }

    /**
     * @return array<int, array<string, string|int>>
     */
    private function customerRows(Filters $filters, int $limit = 0): array
    {
        [$where, $args] = $this->lineWhere($filters);
        $limit_sql = '';
        if ($limit > 0)
        {
            $limit_sql = ' LIMIT %d';
            $args[] = $limit;
        }

        $visible_start = $this->visibleSessionStartSql();
        $rows = $this->db->getResults($this->db->prepare(
            "SELECT COALESCE(NULLIF(`customer_id`, 0), CAST(`customer_meta`.`meta_value` AS UNSIGNED)) AS `customer_id`,
                COUNT(DISTINCT `booking_post_id`) AS `booking_count`,
                SUM(`quantity`) AS `quantity`,
                MIN($visible_start) AS `first_session`,
                MAX($visible_start) AS `last_session`
            FROM `#__daytidy_booking_lines`
            LEFT JOIN `#__postmeta` AS `customer_meta`
              ON `customer_meta`.`post_id` = `booking_post_id`
              AND `customer_meta`.`meta_key` = 'daytidy_customer_id'
            WHERE $where
              AND COALESCE(NULLIF(`customer_id`, 0), CAST(`customer_meta`.`meta_value` AS UNSIGNED)) > 0
            GROUP BY COALESCE(NULLIF(`customer_id`, 0), CAST(`customer_meta`.`meta_value` AS UNSIGNED))
            ORDER BY `booking_count` DESC, `quantity` DESC, `customer_id` ASC
            $limit_sql",
            $args
        ), ARRAY_A);

        $results = [];
        foreach ($rows as $row)
        {
            $customer_id = absint($row['customer_id'] ?? 0);
            $customer = Customer::get($customer_id);

            $results[] = [
                'customer_id' => $customer_id,
                // translators: Placeholder values.
                'customer_name' => $customer ? (string) ($customer->display_name ?? trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''))) : sprintf(__('Customer #%d', 'daytidy'), $customer_id),
                'customer_email' => $customer ? (string) ($customer->user_email ?? $customer->email ?? '') : '',
                'booking_count' => absint($row['booking_count'] ?? 0),
                'quantity' => absint($row['quantity'] ?? 0),
                'first_session' => (string) ($row['first_session'] ?? ''),
                'last_session' => (string) ($row['last_session'] ?? ''),
            ];
        }

        return $results;
    }

    /**
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function lineWhere(Filters $filters): array
    {
        $where = [
            '`booking_post_id` IN (
                SELECT `ID`
                FROM `#__posts`
                WHERE `post_type` = %s
            )',
            '`status` IN (' . implode(',', array_fill(0, count(self::LINE_POST_STATUSES), '%s')) . ')',
        ];

        $args = array_merge([
            BookingPost::PT,
        ], self::LINE_POST_STATUSES);

        if ($filters->hasDateRange())
        {
            $visible_start = $this->visibleSessionStartSql();
            $where[] = "$visible_start >= %s";
            $where[] = "$visible_start < %s";
            $args[] = $filters->startUtc();
            $args[] = $filters->endUtcExclusive();
        }

        if ($filters->bookingStatus() !== '')
        {
            $where[] = '`booking_status` = %s';
            $args[] = $filters->bookingStatus();
        }

        if ($filters->paymentStatus() !== '')
        {
            $where[] = '`payment_status` = %s';
            $args[] = $filters->paymentStatus();
        }

        if ($filters->offeringId() > 0)
        {
            $where[] = '`offering_id` = %d';
            $args[] = $filters->offeringId();
        }

        return [implode(' AND ', $where), $args];
    }

    /**
     * @param int[] $booking_ids
     * @return array{ready: bool, amounts: array<int, float>}
     */
    private function refunds(array $booking_ids): array
    {
        $ledger = new PaymentTransactionLedger($this->db);
        if (!$ledger->ready() || !count($booking_ids)) return ['ready' => $ledger->ready(), 'amounts' => []];

        $ids = array_values(array_unique(array_filter(array_map('absint', $booking_ids))));
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        $rows = $this->db->getResults($this->db->prepare(
            "SELECT `booking_id`,
                SUM(CASE WHEN `event_type` = 'refund_reversal' THEN -`amount` ELSE `amount` END) AS `amount`
            FROM `#__daytidy_payment_transactions`
            WHERE `event_type` IN ('refund', 'refund_reversal', 'refund_reinstatement')
              AND `booking_id` IN ($placeholders)
            GROUP BY `booking_id`",
            $ids
        ), ARRAY_A);

        $amounts = [];
        foreach ($rows as $row)
        {
            $amounts[absint($row['booking_id'] ?? 0)] = Price::normalize((float) ($row['amount'] ?? 0));
        }

        return ['ready' => true, 'amounts' => $amounts];
    }

    /**
     * @return array<string, string|int|float>|null
     */
    private function bookingExportRow(int $booking_id): ?array
    {
        $post = get_post($booking_id);
        if (!($post instanceof WP_Post)) return null;

        $booking = new BookingEntity($booking_id);
        $offering = $booking->offering();
        $draft = $booking->getData();
        $transaction = $booking->getTransaction();
        $customer = (new Customer())->booking($booking_id);

        $gateway = '';
        try
        {
            $gateway = $transaction->hasGateway() ? $transaction->getGateway()->name() : '';
        }
        catch (Throwable $e)
        {
            $gateway = '';
        }

        $currency = $transaction->getCurrency() ?: Config::general()->currency();
        $sessions = $draft->getAllSessions();
        $timezone = $offering ? $offering->getTimeZone() : wp_timezone();
        $total = $transaction->getTotal() > 0 ? $transaction->getTotal() : (float) get_post_meta($booking_id, 'daytidy_total', true);
        $payable = $this->payableAmount($this->transactionData($booking_id), $total);

        return [
            'ref' => $booking->refId(),
            'booking_id' => $booking_id,
            'offering' => $offering ? get_the_title($offering->id()) : '',
            'customer_name' => $customer ? (string) ($customer->display_name ?? trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''))) : '',
            'customer_email' => $customer ? (string) ($customer->user_email ?? $customer->email ?? '') : '',
            'booking_status' => $booking->bookingStatusValue(),
            'payment_status' => $booking->paymentStatusValue(),
            'total' => Price::value($total, $currency),
            'payable' => Price::value($payable, $currency),
            'currency' => $currency,
            'gateway' => $gateway,
            'coupon' => $transaction->getCouponCodes() ?: (string) get_post_meta($booking_id, 'daytidy_coupon', true),
            'submitted_at' => $this->renderDate((string) get_post_meta($booking_id, 'daytidy_submitted_at', true), $timezone),
            'sessions' => $draft->usesAppointments() ? implode(' | ', (new Appointments($draft))->labels()) : (count($sessions) ? DateTime::render($sessions, DateTimeFormat::wp(), $timezone, ' | ') : ''),
            'options' => $this->optionLabels($booking),
            'resources' => wp_strip_all_tags($booking->resourcesSummary()),
        ];
    }

    private function optionLabels(BookingEntity $booking): string
    {
        $offering = $booking->offering();
        if (!$offering) return '';

        $labels = [];
        foreach ($booking->getData()->getOptions() as $option_id => $quantity)
        {
            $option = $offering->getOptions()->get(absint($option_id));
            if (!$option) continue;

            $label = $option->title();
            if (absint($quantity) > 1) $label .= ' (' . absint($quantity) . ')';
            $labels[] = $label;
        }

        return implode(' | ', $labels);
    }

    private function visibleSessionStartSql(): string
    {
        return 'COALESCE(`session_visible_starts_at`, `session_starts_at`)';
    }

    private function visibleSessionEndSql(): string
    {
        return 'COALESCE(`session_visible_ends_at`, `session_ends_at`)';
    }

    /** @param array<string, mixed> $transaction */
    private function payableAmount(array $transaction, float $total): float
    {
        $payable = $transaction['payable'] ?? null;

        return Price::normalize(is_numeric($payable) ? (float) $payable : $total);
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionData(int $booking_id): array
    {
        $json = (string) get_post_meta($booking_id, 'daytidy_transaction', true);
        $data = json_decode($json, true);
        if (!is_array($data)) $data = json_decode(stripslashes($json), true);

        return is_array($data) ? $data : [];
    }

    private function renderDate(string $datetime, \DateTimeZone $timezone): string
    {
        if (!strtotime($datetime)) return '';

        return DateTime::render($datetime, DateTimeFormat::wp(), $timezone);
    }
}
