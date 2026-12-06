<?php
namespace DayTidy\Plugin;

use DayTidy\Admin\Screens;
use DayTidy\Capabilities;
use DayTidy\Assets;
use DayTidy\Connect\Connection;
use Webilia\WP\AnnouncementManager;
use Webilia\WP\Plugin\UIFeedback;

/** Free owns shared services; Pro supplies only its product configuration. */
final class Engagement
{
    private static bool $registered = false;
    private static ?string $pro = null;
    /** @var array<string, bool> */
    private static array $feedback = [];

    public static function register(): void
    {
        // Translate configuration on init, before the shared scheduler at priority 10.
        if (!did_action('init'))
        {
            add_action('init', [self::class, 'register'], 0);
            return;
        }

        if (self::$registered) return;
        self::$registered = true;
        self::announcements();
        self::feedback(Feedback::config());
        add_action('admin_enqueue_scripts', [self::class, 'theme']);
    }

    /** @param array<string, mixed> $config */
    public static function registerPro(array $config): void
    {
        self::$pro = (string) $config['basename'];
        self::announcements();
        self::feedback($config);
    }

    /** @param array<string, mixed> $config */
    private static function feedback(array $config): void
    {
        $basename = (string) $config['basename'];
        if (isset(self::$feedback[$basename])) return;
        self::$feedback[$basename] = true;
        new UIFeedback(array_merge($config, [
            'ui_url' => self::uiUrl(),
            'package_url' => Profile::getInstance()->url() . '/vendor/webilia/wp',
        ]));
    }

    public static function uiUrl(): string
    {
        return Profile::getInstance()->url() . '/vendor/webilia/ui';
    }

    public static function announcements(): void
    {
        AnnouncementManager::register('daytidy', [
            'basenames' => array_values(array_filter([Profile::getInstance()->basename(), self::$pro])),
            'capability' => Capabilities::ACCESS_ADMIN,
            'private_connection' => [Connection::class, 'announcementConnection'],
            'screens' => Screens::ids(), 'class' => 'daytidy-engagement',
            'ui_url' => self::uiUrl(),
            'package_url' => Profile::getInstance()->url() . '/vendor/webilia/wp',
            'title' => __('DayTidy announcements', 'daytidy'),
            'labels' => [
                'tabs' => __('Announcement status', 'daytidy'),
                'active' => __('Active', 'daytidy'),
                'dismissed' => __('Dismissed', 'daytidy'),
                'dismiss' => __('Dismiss', 'daytidy'),
                'close' => __('Close announcements', 'daytidy'),
                'empty_active' => __('No active announcements.', 'daytidy'),
                'empty_dismissed' => __('No dismissed announcements.', 'daytidy'),
                'loading' => __('Loading announcements…', 'daytidy'),
                'error' => __('Announcements are unavailable. Try again later.', 'daytidy'),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public static function action(): array
    {
        if (!self::$registered) return [];
        $action = AnnouncementManager::action('daytidy');
        if ($action) $action['icon'] = 'inbox';
        return $action;
    }

    public static function removePro(): void
    {
        self::$pro = null;
        self::announcements();
        // Refresh this consumer's persisted targets without unregistering Free or
        // removing a surviving consumer's schedule. Other sites refresh on init.
        AnnouncementManager::schedule();
    }

    public static function theme(): void
    {
        $screen = get_current_screen();
        if (!Screens::owns($screen) && (!$screen || !in_array($screen->id, ['plugins', 'plugins-network'], true))) return;
        Assets::theme();
    }
}
