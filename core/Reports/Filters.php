<?php
namespace DayTidy\Reports;

use DayTidy\Booking\StateService;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DateTimeImmutable;
use DateTimeZone;
use Exception;

class Filters
{
    const PERIOD_TODAY = 'today';
    const PERIOD_TOMORROW = 'tomorrow';
    const PERIOD_YESTERDAY = 'yesterday';
    const PERIOD_LAST_7_DAYS = 'last_7_days';
    const PERIOD_NEXT_7_DAYS = 'next_7_days';
    const PERIOD_LAST_28_DAYS = 'last_28_days';
    const PERIOD_CURRENT_MONTH = 'current_month';
    const PERIOD_NEXT_MONTH = 'next_month';
    const PERIOD_LAST_MONTH = 'last_month';
    const PERIOD_CURRENT_QUARTER = 'current_quarter';
    const PERIOD_NEXT_QUARTER = 'next_quarter';
    const PERIOD_LAST_QUARTER = 'last_quarter';
    const PERIOD_YEAR_TO_DATE = 'year_to_date';
    const PERIOD_LAST_YEAR = 'last_year';
    const PERIOD_ALL_TIME = 'all_time';
    const PERIOD_CUSTOM = 'custom';

    private string $period;
    private string $start_date;
    private string $end_date;
    private string $booking_status;
    private string $payment_status;
    private int $offering_id;

    public function __construct(
        string $start_date = '',
        string $end_date = '',
        string $booking_status = '',
        string $payment_status = '',
        int $offering_id = 0,
        string $period = ''
    ) {
        $this->period = $this->sanitizePeriod($period, $start_date !== '' || $end_date !== '');
        [$default_start, $default_end] = $this->periodRange($this->period);

        $this->start_date = $this->date($start_date, $default_start);
        $this->end_date = $this->date($end_date, $default_end);
        $this->booking_status = BookingStatus::valid($booking_status) ? $booking_status : '';
        $this->payment_status = PaymentStatus::valid($payment_status) ? $payment_status : '';
        $this->offering_id = absint($offering_id);

        if ($this->period !== self::PERIOD_CUSTOM)
        {
            [$this->start_date, $this->end_date] = [$default_start, $default_end];
        }

        if ($this->start_date > $this->end_date)
        {
            [$this->start_date, $this->end_date] = [$this->end_date, $this->start_date];
        }
    }

    /**
     * @param array<string, mixed> $source
     */
    public static function fromRequest(array $source): self
    {
        return new self(
            isset($source['start_date']) && is_scalar($source['start_date']) ? sanitize_text_field(wp_unslash((string) $source['start_date'])) : '',
            isset($source['end_date']) && is_scalar($source['end_date']) ? sanitize_text_field(wp_unslash((string) $source['end_date'])) : '',
            isset($source[StateService::META_BOOKING_STATUS]) && is_scalar($source[StateService::META_BOOKING_STATUS]) ? sanitize_key(wp_unslash((string) $source[StateService::META_BOOKING_STATUS])) : '',
            isset($source[StateService::META_PAYMENT_STATUS]) && is_scalar($source[StateService::META_PAYMENT_STATUS]) ? sanitize_key(wp_unslash((string) $source[StateService::META_PAYMENT_STATUS])) : '',
            isset($source['daytidy_offering']) && is_scalar($source['daytidy_offering']) ? absint(wp_unslash((string) $source['daytidy_offering'])) : 0,
            isset($source['period']) && is_scalar($source['period']) ? sanitize_key(wp_unslash((string) $source['period'])) : ''
        );
    }

    public function period(): string
    {
        return $this->period;
    }

    /**
     * @return array<string, string>
     */
    public static function periodOptions(): array
    {
        return [
            self::PERIOD_TODAY => esc_html__('Today', 'daytidy'),
            self::PERIOD_TOMORROW => esc_html__('Tomorrow', 'daytidy'),
            self::PERIOD_YESTERDAY => esc_html__('Yesterday', 'daytidy'),
            self::PERIOD_LAST_7_DAYS => esc_html__('Last 7 Days', 'daytidy'),
            self::PERIOD_NEXT_7_DAYS => esc_html__('Next 7 Days', 'daytidy'),
            self::PERIOD_LAST_28_DAYS => esc_html__('Last 28 Days', 'daytidy'),
            self::PERIOD_CURRENT_MONTH => esc_html__('Current Month', 'daytidy'),
            self::PERIOD_NEXT_MONTH => esc_html__('Next Month', 'daytidy'),
            self::PERIOD_LAST_MONTH => esc_html__('Last Month', 'daytidy'),
            self::PERIOD_CURRENT_QUARTER => esc_html__('Current Quarter', 'daytidy'),
            self::PERIOD_NEXT_QUARTER => esc_html__('Next Quarter', 'daytidy'),
            self::PERIOD_LAST_QUARTER => esc_html__('Last Quarter', 'daytidy'),
            self::PERIOD_YEAR_TO_DATE => esc_html__('Year to Date', 'daytidy'),
            self::PERIOD_LAST_YEAR => esc_html__('Last Year', 'daytidy'),
            self::PERIOD_ALL_TIME => esc_html__('All Time', 'daytidy'),
            self::PERIOD_CUSTOM => esc_html__('Custom', 'daytidy'),
        ];
    }

    public function startDate(): string
    {
        return $this->start_date;
    }

    public function endDate(): string
    {
        return $this->end_date;
    }

    public function bookingStatus(): string
    {
        return $this->booking_status;
    }

    public function paymentStatus(): string
    {
        return $this->payment_status;
    }

    public function offeringId(): int
    {
        return $this->offering_id;
    }

    public function startUtc(): string
    {
        return $this->localBoundary($this->start_date, '00:00:00');
    }

    public function endUtcExclusive(): string
    {
        try
        {
            $date = new DateTimeImmutable($this->end_date . ' 00:00:00', wp_timezone());
            $date = $date->modify('+1 day')->setTimezone(new DateTimeZone('UTC'));

            return $date->format('Y-m-d H:i:s');
        }
        catch (Exception $e)
        {
            return gmdate('Y-m-d H:i:s');
        }
    }

    public function hasDateRange(): bool
    {
        return $this->period !== self::PERIOD_ALL_TIME;
    }

    public function isCustomPeriod(): bool
    {
        return $this->period === self::PERIOD_CUSTOM;
    }

    public function rangeSlug(): string
    {
        if (!$this->hasDateRange()) return self::PERIOD_ALL_TIME;

        return $this->start_date . '-' . $this->end_date;
    }

    /**
     * @return array<string, string|int>
     */
    public function queryArgs(): array
    {
        $args = [
            'period' => $this->period,
        ];

        if ($this->isCustomPeriod())
        {
            $args['start_date'] = $this->start_date;
            $args['end_date'] = $this->end_date;
        }

        if ($this->booking_status !== '') $args[StateService::META_BOOKING_STATUS] = $this->booking_status;
        if ($this->payment_status !== '') $args[StateService::META_PAYMENT_STATUS] = $this->payment_status;
        if ($this->offering_id > 0) $args['daytidy_offering'] = $this->offering_id;

        return $args;
    }

    private function date(string $date, string $default): string
    {
        $date = trim($date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return $default;

        [$year, $month, $day] = array_map('absint', explode('-', $date));
        if (!checkdate($month, $day, $year)) return $default;

        return $date;
    }

    private function sanitizePeriod(string $period, bool $has_dates): string
    {
        $period = sanitize_key($period);
        if (isset(self::periodOptions()[$period])) return $period;

        return $has_dates ? self::PERIOD_CUSTOM : self::PERIOD_CURRENT_MONTH;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function periodRange(string $period): array
    {
        $today = $this->today();

        switch ($period)
        {
            case self::PERIOD_TODAY:
                return [$today->format('Y-m-d'), $today->format('Y-m-d')];

            case self::PERIOD_TOMORROW:
                $tomorrow = $today->modify('+1 day');
                return [$tomorrow->format('Y-m-d'), $tomorrow->format('Y-m-d')];

            case self::PERIOD_YESTERDAY:
                $yesterday = $today->modify('-1 day');
                return [$yesterday->format('Y-m-d'), $yesterday->format('Y-m-d')];

            case self::PERIOD_LAST_7_DAYS:
                return [$today->modify('-6 days')->format('Y-m-d'), $today->format('Y-m-d')];

            case self::PERIOD_NEXT_7_DAYS:
                return [$today->format('Y-m-d'), $today->modify('+6 days')->format('Y-m-d')];

            case self::PERIOD_LAST_28_DAYS:
                return [$today->modify('-27 days')->format('Y-m-d'), $today->format('Y-m-d')];

            case self::PERIOD_NEXT_MONTH:
                $start = $today->modify('first day of next month');
                $end = $today->modify('last day of next month');
                return [$start->format('Y-m-d'), $end->format('Y-m-d')];

            case self::PERIOD_LAST_MONTH:
                $start = $today->modify('first day of last month');
                $end = $today->modify('last day of last month');
                return [$start->format('Y-m-d'), $end->format('Y-m-d')];

            case self::PERIOD_CURRENT_QUARTER:
                return $this->quarterRange($today, 0);

            case self::PERIOD_NEXT_QUARTER:
                return $this->quarterRange($today, 1);

            case self::PERIOD_LAST_QUARTER:
                return $this->quarterRange($today, -1);

            case self::PERIOD_YEAR_TO_DATE:
                return [$today->format('Y-01-01'), $today->format('Y-m-d')];

            case self::PERIOD_LAST_YEAR:
                $year = (int) $today->format('Y') - 1;
                return [$year . '-01-01', $year . '-12-31'];

            case self::PERIOD_ALL_TIME:
                return [wp_date('Y-m-01'), wp_date('Y-m-d')];

            case self::PERIOD_CUSTOM:
            case self::PERIOD_CURRENT_MONTH:
            default:
                return [$today->format('Y-m-01'), $today->format('Y-m-d')];
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function quarterRange(DateTimeImmutable $date, int $offset): array
    {
        $quarter = (int) floor(((int) $date->format('n') - 1) / 3) + 1 + $offset;
        $year = (int) $date->format('Y');

        while ($quarter < 1)
        {
            $quarter += 4;
            $year--;
        }

        while ($quarter > 4)
        {
            $quarter -= 4;
            $year++;
        }

        $start_month = (($quarter - 1) * 3) + 1;
        $start = new DateTimeImmutable(sprintf('%d-%02d-01 00:00:00', $year, $start_month), wp_timezone());
        $end = $start->modify('+3 months')->modify('-1 day');

        return [$start->format('Y-m-d'), $end->format('Y-m-d')];
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable(wp_date('Y-m-d') . ' 00:00:00', wp_timezone());
    }

    private function localBoundary(string $date, string $time): string
    {
        try
        {
            return (new DateTimeImmutable($date . ' ' . $time, wp_timezone()))
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');
        }
        catch (Exception $e)
        {
            return gmdate('Y-m-d H:i:s');
        }
    }
}
