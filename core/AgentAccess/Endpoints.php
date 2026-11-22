<?php

namespace DayTidy\AgentAccess;

use DayTidy\Plugin\Profile;
use Throwable;
use WP_Site;

final class Endpoints
{
    public function init(): void
    {
        add_action('DayTidy/C__HourlySchedule', [self::class, 'cleanup']);
        add_action('wp_initialize_site', [self::class, 'initializeSite'], 20);
        Administration::cli();
        (new PublicEndpoints())->init();
        (new GuestEndpoints())->init();
        add_action(GuestCancellation::MAIL_HOOK, [GuestCancellation::class, 'deliver']);
        (new A2aEndpoint())->init();
        (new A2aDiscovery())->init();
    }

    public static function initializeSite(WP_Site $site): void
    {
        if (!function_exists('is_plugin_active_for_network')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
        if (!is_plugin_active_for_network(Profile::getInstance()->basename())) return;
        switch_to_blog((int) $site->blog_id);
        try { Store::install(); }
        catch (Throwable $error) { /* Normal booking remains available. */ }
        finally { restore_current_blog(); }
    }

    public static function cleanup(): void
    {
        try
        {
            $store = new Store();
            $now = time();
            foreach (['snapshots' => 72, 'limits' => 150] as $kind => $maximum)
            {
                for ($batch = 0; $batch < $maximum; $batch++)
                    if ($store->purge($kind, $now) < 1000) break;
            }

            (new GuestOperations($store))->expireRegistrations();
            (new OperationLedger($store))->maintain();
            foreach (['operations', 'effects', 'audit'] as $kind) $store->purge($kind, $now);
        }
        catch (Throwable $error) { /* Unavailable storage is retried by the next cron. */ }
    }
}
