<?php
namespace DayTidy\Admin;

use DayTidy\Application\OfferingQueries;
use DayTidy\Config;
use DayTidy\Modules;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;
use DayTidy\Onboarding\State as OnboardingState;
use DayTidy\Posts\Offering;
use DayTidy\Segments\Offering\Booking as BookingSegment;
use DayTidy\SingleOffering\Config as OfferingPageConfig;
use DayTidy\SingleOffering\PageResolver;
use WP_Post;

final class PageStates
{
    private const OFFERING_REDIRECT = 'daytidy_offering_redirect';
    private const GATEWAY_APPRECIATION = 'daytidy_gateway_appreciation';

    /** @var array<int, array<int, array<string, string>>> */
    private array $sites = [];

    public function init(): void
    {
        add_filter('display_post_states', [$this, 'filter'], 10, 2);
    }

    /**
     * @param array<string, string> $states
     * @return array<string, string>
     */
    public function filter(array $states, WP_Post $post): array
    {
        if ($post->post_type !== 'page' || !$this->isPagesList()) return $states;

        $site_id = get_current_blog_id();
        $this->sites[$site_id] ??= $this->collect();
        $labels = $this->sites[$site_id][$post->ID] ?? [];

        if ($post->post_status !== 'publish') unset($labels[self::OFFERING_REDIRECT], $labels[self::GATEWAY_APPRECIATION]);

        return $states + $labels;
    }

    private function isPagesList(): bool
    {
        if (doing_action('wp_ajax_inline-save')) return true;

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        return $screen && $screen->id === 'edit-page';
    }

    /** @return array<int, array<string, string>> */
    private function collect(): array
    {
        $pages = [];

        if (shortcode_exists('daytidy-customer-portal'))
        {
            $portal_page = PortalSettings::pageId();
            if ($portal_page > 0) $pages[$portal_page]['daytidy_customer_portal'] = esc_html__('DayTidy Customer Portal Page', 'daytidy');
        }

        // Pro registers the shortcode only when the module is available and enabled.
        if (shortcode_exists('daytidy-dashboard'))
        {
            $dashboard_page = (int) (Config::module('dashboard')['page'] ?? 0);
            if ($dashboard_page > 0) $pages[$dashboard_page]['daytidy_frontend_dashboard'] = esc_html__('DayTidy Frontend Dashboard Page', 'daytidy');
        }

        $booking_page = $this->bookingPageId();
        if ($booking_page > 0) $pages[$booking_page]['daytidy_booking'] = esc_html__('DayTidy Booking Page', 'daytidy');

        foreach ($this->redirectPageIds() as $page_id)
        {
            $pages[$page_id][self::OFFERING_REDIRECT] = esc_html__('DayTidy Offering Redirect Target', 'daytidy');
        }

        foreach ((new OfferingQueries())->bookingGateways() as $gateway)
        {
            $redirect = $gateway->options()['redirect'] ?? 0;
            $page_id = is_numeric($redirect) ? (int) $redirect : 0;
            if ($page_id > 0) $pages[$page_id][self::GATEWAY_APPRECIATION] = esc_html__('DayTidy Gateway Appreciation Page', 'daytidy');
        }

        return $pages;
    }

    private function bookingPageId(): int
    {
        $tags = array_values(array_filter(['daytidy-booking', BookingSegment::SHORTCODE], 'shortcode_exists'));
        if (!$tags) return 0;

        $state = (new OnboardingState())->get();
        $page_id = (int) ($state['page_id'] ?? 0);
        $offering_id = (int) ($state['offering_id'] ?? 0);
        if ($page_id <= 0 || $offering_id <= 0) return 0;

        $offering = get_post($offering_id);
        if (!$offering || $offering->post_type !== Offering::PT || $offering->post_status === 'trash') return 0;

        $page = get_post($page_id);
        if (!$page || $page->post_type !== 'page') return 0;

        preg_match_all('/' . get_shortcode_regex($tags) . '/s', $page->post_content, $matches, PREG_SET_ORDER);
        foreach ($matches as $match)
        {
            if ($match[1] === '[' && ($match[6] ?? '') === ']') continue;

            $attributes = shortcode_parse_atts($match[3]);
            if (absint($attributes['id'] ?? 0) === $offering_id) return $page_id;
        }

        return 0;
    }

    /** @return int[] */
    private function redirectPageIds(): array
    {
        if (!post_type_exists(Offering::PT) || !Modules::enabled(OfferingPageConfig::MODULE)) return [];

        $args = [
            'post_type' => Offering::PT,
            'post_status' => ['publish', 'private'],
            'posts_per_page' => -1,
            'fields' => 'ids',
            'orderby' => 'none',
        ];

        $global_target = OfferingPageConfig::global()['target'];
        if ($global_target['type'] !== OfferingPageConfig::TARGET_PAGE || $global_target['page_id'] <= 0)
        {
            $args['meta_key'] = OfferingPageConfig::TARGET_PAGE_META;
        }

        $offering_ids = get_posts($args);
        if (!$offering_ids) return [];

        update_meta_cache('post', $offering_ids);
        $resolver = new PageResolver();
        $pages = [];
        foreach ($offering_ids as $offering_id)
        {
            if ($resolver->hasLocalPage($offering_id)) continue;

            $target = $resolver->target($offering_id);
            $page_id = $target['page_id'];
            if ($target['type'] === OfferingPageConfig::TARGET_PAGE && $page_id > 0) $pages[$page_id] = true;
        }

        return array_keys($pages);
    }
}
