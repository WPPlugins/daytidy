<?php
namespace DayTidy\Admin;

use DayTidy\Assets;
use DayTidy\Connect\Product;
use DayTidy\Plugin\Profile;
use Webilia\WP\View;

final class DashboardWidget
{
    public function init(): void
    {
        add_action('wp_dashboard_setup', [$this, 'register']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
    }

    public function register(): void
    {
        if (is_network_admin() || !current_user_can('read')) return;

        wp_add_dashboard_widget('daytidy_news_updates', esc_html__('DayTidy', 'daytidy'), [$this, 'output']);
    }

    public function assets(string $hook): void
    {
        if ($hook !== 'index.php' || is_network_admin() || !current_user_can('read')) return;

        wp_enqueue_style('daytidy-dashboard-widget', Assets::url('dist/css/dashboard-widget.css'), [], (new Assets())->version());
    }

    public function output(): void
    {
        if (!function_exists('fetch_feed')) require_once ABSPATH . 'wp-includes/feed.php';

        $rss = fetch_feed('https://daytidy.com/rss.xml');
        $items = [];
        $error = null;

        if (is_wp_error($rss)) $error = __('Unable to retrieve news.', 'daytidy');
        else
        {
            $feed_items = $rss->get_items(0, $rss->get_item_quantity(5));
            if (!$feed_items) $error = __('No news items found.', 'daytidy');
            else
            {
                foreach ($feed_items as $item)
                {
                    $items[] = [
                        'title' => (string) $item->get_title(),
                        'url' => (string) $item->get_link(),
                        'date' => $item->get_date('U') ? (string) $item->get_date(get_option('date_format')) : '',
                        'description' => wp_trim_words(wp_strip_all_tags((string) $item->get_description()), 20, '...'),
                    ];
                }
            }
        }

        (new View(Profile::getInstance()))->print('admin.dashboard-widget', [
            'items' => $items,
            'error' => $error,
            'is_pro' => Product::active(),
        ]);
    }
}
