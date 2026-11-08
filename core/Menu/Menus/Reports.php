<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;
use DayTidy\Reports\CsvExporter;
use DayTidy\Reports\Filters;
use DayTidy\Reports\Repository;
use Webilia\WP\Interfaces\Initiable;

class Reports extends Base implements Initiable
{
    const PAGE = 'daytidy-reports';
    const ACTION_EXPORT_BOOKINGS = 'daytidy_reports_export_bookings';
    const ACTION_EXPORT_CUSTOMERS = 'daytidy_reports_export_customers';
    const NONCE_ACTION = 'daytidy-reports-export';
    const NONCE_FIELD = '_wpnonce';

    private Repository $repository;
    private CsvExporter $exporter;

    public function __construct(?Repository $repository = null, ?CsvExporter $exporter = null)
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::VIEW_REPORTS,
            'slug' => self::PAGE,
            'callback' => [$this, 'output'],
            'position' => 6,
        ]);

        $this->repository = $repository ?: new Repository();
        $this->exporter = $exporter ?: new CsvExporter();
    }

    public function init(): void
    {
        add_action('admin_post_' . self::ACTION_EXPORT_BOOKINGS, [$this, 'exportBookings']);
        add_action('admin_post_' . self::ACTION_EXPORT_CUSTOMERS, [$this, 'exportCustomers']);
    }

    public function label(): string
    {
        return esc_html__('Reports', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Reports', 'daytidy');
    }

    public function output(): void
    {
        if (!current_user_can(Capabilities::VIEW_REPORTS))
        {
            wp_die(esc_html__('You are not allowed to view DayTidy reports.', 'daytidy'), '', ['response' => 403]);
        }

        $filters = Filters::fromRequest($_GET);
        $can_manage_customers = current_user_can(Capabilities::MANAGE_CUSTOMERS);
        $data = [
            'filters' => $filters,
            'booking_export_url' => $this->exportUrl(self::ACTION_EXPORT_BOOKINGS, $filters),
            'customer_export_url' => '',
            'can_export_bookings' => $can_manage_customers,
            'can_export_customers' => false,
            'wrap_class' => 'daytidy-reports-wrap daytidy-reports-wrap-basic',
        ];
        $data = (array) apply_filters('DayTidy/F__DayTidy/Menu/Menus/Reports__output/data', $data, $this);
        $template = (string) apply_filters('DayTidy/F__DayTidy/Menu/Menus/Reports__output/template', 'menus.reports.basic', $this, $data);

        $this->print($template, $data);
    }

    public function exportBookings(): void
    {
        $this->authorizeExport(Capabilities::MANAGE_CUSTOMERS);

        $filters = Filters::fromRequest($_GET);
        $this->exporter->download(
            'daytidy-bookings-' . $filters->rangeSlug() . '.csv',
            $this->repository->bookingExportRows($filters),
            $this->bookingColumns()
        );
    }

    public function exportCustomers(): void
    {
        if (!$this->canExportCustomers())
        {
            wp_die(esc_html__('Customer report exports require DayTidy Pro.', 'daytidy'), '', ['response' => 403]);
        }

        $this->authorizeExport(Capabilities::MANAGE_CUSTOMERS);

        $filters = Filters::fromRequest($_GET);
        $this->exporter->download(
            'daytidy-customers-' . $filters->rangeSlug() . '.csv',
            $this->repository->customerExportRows($filters),
            $this->customerColumns()
        );
    }

    /**
     * @return string[]
     */
    public function bookingColumns(): array
    {
        return [
            'ref',
            'booking_id',
            'offering',
            'customer_name',
            'customer_email',
            'booking_status',
            'payment_status',
            'total',
            'payable',
            'currency',
            'gateway',
            'coupon',
            'submitted_at',
            'sessions',
            'options',
            'resources',
        ];
    }

    /**
     * @return string[]
     */
    public function customerColumns(): array
    {
        return [
            'customer_id',
            'customer_name',
            'customer_email',
            'booking_count',
            'quantity',
            'first_session',
            'last_session',
        ];
    }

    public function exportUrl(string $action, Filters $filters): string
    {
        return add_query_arg(array_merge([
            'action' => $action,
            self::NONCE_FIELD => wp_create_nonce(self::NONCE_ACTION),
        ], $filters->queryArgs()), admin_url('admin-post.php'));
    }

    public function canExportCustomers(): bool
    {
        return current_user_can(Capabilities::MANAGE_CUSTOMERS)
            && (bool) apply_filters('DayTidy/F__DayTidy/Menu/Menus/Reports__canExportCustomers/enabled', false, $this);
    }

    private function authorizeExport(string $capability): void
    {
        if (!current_user_can(Capabilities::VIEW_REPORTS) || !current_user_can($capability))
        {
            wp_die(esc_html__('You are not allowed to export DayTidy reports.', 'daytidy'), '', ['response' => 403]);
        }

        check_admin_referer(self::NONCE_ACTION, self::NONCE_FIELD);
    }

    public function repository(): Repository
    {
        return $this->repository;
    }
}
