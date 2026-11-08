<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Config;
use DayTidy\Modules\Booking\CustomerPortal\Ajax\Cancel;
use DayTidy\Modules\Booking\CustomerPortal\Ajax\CreatePage;
use DayTidy\Modules\Booking\CustomerPortal\Ajax\SendCode;
use DayTidy\Modules\Booking\CustomerPortal\Ajax\VerifyCode;
use WP_Post;

class Module
{
    public function init(): void
    {
        (new UrlService())->init();
        (new PageSetup())->init();
        (new Shortcode())->init();
        new CreatePage();
        new SendCode();
        new VerifyCode();
        new Cancel();

        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModuleOptions__perform/data', [$this, 'normalizeSettings']);
        add_action('post_updated', [$this, 'maybeMarkRewriteFlushForPortalPage'], 10, 3);
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    public function normalizeSettings(array $data): array
    {
        if (!isset($data['modules'], $data['modules']['booking']) || !is_array($data['modules']['booking'])) return $data;

        $booking = $data['modules']['booking'];
        $current_page_id = absint(Config::module('booking')[PortalSettings::PAGE_ID] ?? 0);
        $page_id = absint($booking[PortalSettings::PAGE_ID] ?? 0);

        if ($page_id !== $current_page_id)
        {
            UrlService::markRewriteFlush();
            if ($page_id) PageSetup::syncSeededNotificationPortalLinks();
        }

        $booking[PortalSettings::PAGE_ID] = $page_id;
        $booking[PortalSettings::CANCELLATION_ENABLED] = empty($booking[PortalSettings::CANCELLATION_ENABLED]) ? 0 : 1;
        $booking[PortalSettings::CANCELLATION_CUTOFF_HOURS] = max(
            1,
            absint($booking[PortalSettings::CANCELLATION_CUTOFF_HOURS] ?? PortalSettings::DEFAULT_CUTOFF_HOURS)
        );

        $data['modules']['booking'] = $booking;

        return $data;
    }

    public function maybeMarkRewriteFlushForPortalPage(int $post_id, WP_Post $post_after, WP_Post $post_before): void
    {
        if ($post_after->post_type !== 'page') return;

        $page_id = PortalSettings::pageId();
        if ($post_id !== $page_id && !in_array($post_id, get_post_ancestors($page_id), true)) return;

        $permalink_changed = $post_after->post_name !== $post_before->post_name
            || (int) $post_after->post_parent !== (int) $post_before->post_parent
            || $post_after->post_status !== $post_before->post_status;

        if ($permalink_changed) UrlService::markRewriteFlush();
    }
}
