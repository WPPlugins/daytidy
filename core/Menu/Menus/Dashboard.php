<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Db;
use DayTidy\Menu\Base;
use DayTidy\Modules;
use DayTidy\Plugin\Profile;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Reports\Filters;
use DayTidy\Reports\Repository as ReportsRepository;
use DateTimeImmutable;
use DateTimeZone;

class Dashboard extends Base
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'type' => Base::MAIN,
            'capability' => Capabilities::ACCESS_ADMIN,
            'slug' => 'daytidy',
            'callback' => [$this, 'output'],
            'icon' => Profile::getInstance()->url() . '/assets/img/daytidy-admin-menu-mark.svg',
            // Keep DayTidy below Listdom's 26–28 menu group.
            'position' => 30,
        ]);
    }

    public function label(): string
    {
        return esc_html__('DayTidy', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Dashboard', 'daytidy');
    }

    /**
     * To print the menu content
     * @return void
     */
    public function output(): void
    {
        $current_filters = new Filters('', '', '', '', 0, Filters::PERIOD_CURRENT_MONTH);
        $upcoming_filters = new Filters('', '', '', '', 0, Filters::PERIOD_NEXT_7_DAYS);
        $capabilities = [
            'manage_customers' => Modules::enabled('booking/core') && current_user_can(Capabilities::MANAGE_CUSTOMERS),
            'manage_offerings' => Modules::enabled('offering/core') && current_user_can(Capabilities::MANAGE_OFFERINGS),
            'manage_resources' => Modules::enabled('offering/core') && Modules::enabled('resources/core') && current_user_can(Capabilities::MANAGE_RESOURCES),
            'manage_settings' => current_user_can(Capabilities::MANAGE_SETTINGS),
            'manage_views' => Modules::enabled('views/core') && current_user_can(Capabilities::MANAGE_OFFERINGS),
            'view_reports' => Modules::enabled('booking/core') && current_user_can(Capabilities::VIEW_REPORTS),
        ];
        $current_summary = [];
        $upcoming_session_total = 0;
        $session_activity = [];
        $upcoming_sessions = [];
        $top_offerings = [];

        if ($capabilities['view_reports'])
        {
            $reports = new ReportsRepository();
            $current_summary = [
                'booking_count' => $reports->bookingCount($current_filters),
                'booking_status_counts' => $reports->statusCounts($current_filters, 'booking_status'),
                'payment_status_counts' => $reports->statusCounts($current_filters, 'payment_status'),
                'resources' => $capabilities['manage_resources'] ? $reports->resources($current_filters) : [],
                'customers' => $capabilities['manage_customers'] ? $reports->customers($current_filters) : [],
            ];
            $upcoming_session_total = $reports->upcomingSessionCount($upcoming_filters);
            $session_activity = $reports->sessionActivity(new Filters('', '', '', '', 0, Filters::PERIOD_LAST_28_DAYS));
            $upcoming_sessions = $this->upcomingSessions($reports->upcomingSessions($upcoming_filters));
            $top_offerings = $this->topOfferings($reports->topOfferings($current_filters));
        }

        $overview = [
            'offerings' => $capabilities['manage_offerings'] ? $this->postTypeCount(OfferingPost::PT) : 0,
            'resources' => $capabilities['manage_resources'] ? $this->resourceCounts() : [],
        ];

        $first_time_setup = $capabilities['manage_offerings'] && (int) $overview['offerings'] === 0;

        $this->print('menus.dashboard.tpl', compact(
            'capabilities',
            'current_filters',
            'current_summary',
            'first_time_setup',
            'overview',
            'session_activity',
            'top_offerings',
            'upcoming_filters',
            'upcoming_sessions',
            'upcoming_session_total'
        ));
    }

    /**
     * @param array<int, array<string, string|int>> $rows
     * @return array<int, array<string, string|int>>
     */
    private function upcomingSessions(array $rows): array
    {
        $results = [];
        $utc = new DateTimeZone('UTC');
        $today = wp_date('Y-m-d');
        $tomorrow = (new DateTimeImmutable('today', wp_timezone()))->modify('+1 day')->format('Y-m-d');

        foreach ($rows as $row)
        {
            $starts_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', (string) $row['starts_at'], $utc);
            $ends_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', (string) $row['ends_at'], $utc);
            if (!$starts_at || !$ends_at) continue;

            $offering_id = (int) $row['offering_id'];
            $date = $starts_at->setTimezone(wp_timezone())->format('Y-m-d');
            $date_label = $date === $today ? __('Today', 'daytidy') : ($date === $tomorrow ? __('Tomorrow', 'daytidy') : wp_date('M j', $starts_at->getTimestamp()));
            $results[] = [
                'offering_id' => $offering_id,
                'title' => html_entity_decode(get_the_title($offering_id) ?: sprintf(__('Offering #%d', 'daytidy'), $offering_id), ENT_QUOTES, 'UTF-8'),
                'status' => (string) ($row['status'] ?? ''),
                'date' => $date_label,
                'time' => wp_date(get_option('time_format'), $starts_at->getTimestamp()) . '–' . wp_date(get_option('time_format'), $ends_at->getTimestamp()),
            ];
        }

        return $results;
    }

    /**
     * @param array<int, array<string, int>> $rows
     * @return array<int, array<string, string|int>>
     */
    private function topOfferings(array $rows): array
    {
        foreach ($rows as &$row)
        {
            $offering_id = (int) $row['offering_id'];
            $row['title'] = html_entity_decode(get_the_title($offering_id) ?: sprintf(__('Offering #%d', 'daytidy'), $offering_id), ENT_QUOTES, 'UTF-8');
        }

        unset($row);

        return $rows;
    }

    private function postTypeCount(string $post_type): int
    {
        $counts = wp_count_posts($post_type);
        if (!$counts) return 0;

        $total = 0;
        foreach ((array) $counts as $status => $count)
        {
            if (in_array((string) $status, ['trash', 'auto-draft', 'inherit'], true)) continue;
            $total += absint($count);
        }

        return $total;
    }

    /**
     * @return array<string, int>
     */
    private function resourceCounts(): array
    {
        $db = new Db();

        return [
            'total' => absint($db->getVar('SELECT COUNT(*) FROM `#__daytidy_resources`')),
            'active' => absint($db->getVar('SELECT COUNT(*) FROM `#__daytidy_resources` WHERE `active` = 1')),
        ];
    }

}
