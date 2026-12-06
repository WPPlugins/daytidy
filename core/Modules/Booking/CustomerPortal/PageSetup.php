<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Capabilities;
use DayTidy\Config;
use DayTidy\Modules\Notifications\Defaults as NotificationDefaults;
use DayTidy\Modules\Notifications\Registry as NotificationRegistry;
use DayTidy\Options\General as GeneralOption;
use DayTidy\Posts\Notification as NotificationPost;
use WP_Error;
use WP_Post;

class PageSetup
{
    const ACTION = 'daytidy_customer_portal_create_page';

    public function init(): void
    {
        add_action('admin_post_' . self::ACTION, [$this, 'create']);
    }

    public function create(): void
    {
        if (!current_user_can(Capabilities::MANAGE_SETTINGS)) wp_die(esc_html__('You do not have permission to manage DayTidy settings.', 'daytidy'));
        check_admin_referer(self::ACTION);

        $page_id = self::ensurePage();

        wp_safe_redirect(add_query_arg('daytidy_customer_portal_created', $page_id ? 1 : 0, wp_get_referer() ?: admin_url('admin.php?page=daytidy-settings')));
        exit;
    }

    public static function ensurePage(): int
    {
        $page_id = PortalSettings::pageId();
        if (!self::isUsablePortalPage($page_id))
        {
            $page_id = wp_insert_post([
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => esc_html__('My Bookings', 'daytidy'),
                'post_content' => '[daytidy-customer-portal]',
            ], true);
        }

        if (!$page_id || $page_id instanceof WP_Error) return 0;

        $page_id = absint($page_id);
        $booking_settings = Config::module('booking');
        $booking_settings[PortalSettings::PAGE_ID] = $page_id;

        (new GeneralOption())->merge([
            'modules' => [
                'booking' => $booking_settings,
            ],
        ]);

        UrlService::markRewriteFlush();
        self::syncSeededNotificationPortalLinks();

        return $page_id;
    }

    public static function isUsablePortalPage(int $page_id): bool
    {
        $page = $page_id ? get_post($page_id) : null;

        if (!$page instanceof WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish') return false;

        $content = (string) $page->post_content;

        return (\DayTidy\Widgets\Blocks::supported() && has_block('daytidy/customer-portal', $content))
            || has_shortcode($content, 'daytidy-customer-portal')
            || preg_match('/\[daytidy-customer-portal(?:[\s\]\/]|$)/', $content) === 1;
    }

    public static function syncSeededNotificationPortalLinks(): void
    {
        if (!post_type_exists(NotificationPost::PT)) return;

        foreach (self::seededNotificationIds() as $notification_id)
        {
            $trigger = (string) get_post_meta($notification_id, 'daytidy_notification_trigger', true);
            if ($trigger === '' || $trigger === NotificationRegistry::TRIGGER_CUSTOMER_PORTAL_VERIFICATION_CODE) continue;

            $templates = get_post_meta($notification_id, 'daytidy_notification_templates', true);
            if (!is_array($templates)) continue;
            if (!isset($templates[NotificationRegistry::CONTEXT_PRIMARY_BOOKER]) || !is_array($templates[NotificationRegistry::CONTEXT_PRIMARY_BOOKER])) continue;

            $template = $templates[NotificationRegistry::CONTEXT_PRIMARY_BOOKER];
            $content = (string) ($template['content'] ?? '');
            if (strpos($content, '{booking_portal_url}') !== false) continue;
            if ($content !== (string) NotificationDefaults::template($trigger, NotificationRegistry::CONTEXT_PRIMARY_BOOKER, false)['content']) continue;

            $template['content'] = NotificationDefaults::template($trigger, NotificationRegistry::CONTEXT_PRIMARY_BOOKER, true)['content'];
            $templates[NotificationRegistry::CONTEXT_PRIMARY_BOOKER] = $template;

            update_post_meta($notification_id, 'daytidy_notification_templates', $templates);
        }
    }

    /**
     * @return int[]
     */
    private static function seededNotificationIds(): array
    {
        $ids = get_posts([
            'post_type' => NotificationPost::PT,
            'post_status' => ['publish', 'future', 'draft', 'pending', 'private'],
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => [
                [
                    'key' => 'daytidy_notification_seed_key',
                    'compare' => 'EXISTS',
                ],
                [
                    'key' => 'daytidy_notification_type',
                    'value' => NotificationRegistry::TYPE_EMAIL,
                ],
            ],
        ]);

        return array_map('absint', $ids);
    }

    public static function createUrl(): string
    {
        return wp_nonce_url(
            admin_url('admin-post.php?action=' . self::ACTION),
            self::ACTION
        );
    }
}
