<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\HelpSupport\Diagnostics;
use DayTidy\Menu\Base;
use DayTidy\Menu\Header;
use DayTidy\Shortcodes\Reference;

class HelpSupport extends Base
{
    const PAGE = 'daytidy-help-support';

    private Diagnostics $diagnostics;

    public function __construct(?Diagnostics $diagnostics = null)
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_SETTINGS,
            'slug' => self::PAGE,
            'callback' => [$this, 'output'],
            'position' => 31,
        ]);

        $this->tab = isset($_GET['tab']) ? sanitize_key((string) $_GET['tab']) : 'overview';
        $this->diagnostics = $diagnostics ?: new Diagnostics();
    }

    public function label(): string
    {
        return __('Help & Support', 'daytidy');
    }

    public function title(): string
    {
        return __('Help & Support', 'daytidy');
    }

    public function output(): void
    {
        $tabs = $this->tabs();
        $selected = $this->tab;
        $tab_keys = array_map(static fn(array $tab): string => (string) ($tab['key'] ?? ''), $tabs['tabs']);
        if (!in_array($selected, $tab_keys, true)) $selected = 'overview';

        $sections = $this->diagnostics->sections();
        $warnings = $this->diagnostics->warnings($sections);
        $debug_info = $this->diagnostics->debugInfo($sections, $warnings);
        $site_summary = $this->diagnostics->siteSummary($sections, $warnings);
        $faq_items = $this->faqItems();
        $links = $this->links();
        $offering_shortcodes = $selected === 'shortcodes' ? Reference::offering() : [];
        $page_shortcodes = $selected === 'shortcodes' ? Reference::pages() : [];

        $content = $this->view()->render('menus.help-support.tabs.' . $selected, compact(
            'sections',
            'warnings',
            'debug_info',
            'site_summary',
            'faq_items',
            'links',
            'offering_shortcodes',
            'page_shortcodes'
        ));

        $tabs['selected'] = $selected;
        $this->print('menus.help-support.tpl', compact('tabs', 'content'));
    }

    /**
     * @return array<string, mixed>
     */
    public function tabs(): array
    {
        $tabs = [
            'tabs' => [
                [
                    'key' => 'overview',
                    'label' => __('Overview', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--general',
                ],
                [
                    'key' => 'faq',
                    'label' => __('FAQ', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--bubble-chat-question',
                ],
                [
                    'key' => 'shortcodes',
                    'label' => __('Shortcodes', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--layout',
                ],
                [
                    'key' => 'system-status',
                    'label' => __('System Status', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--first-aid-kit',
                ],
                [
                    'key' => 'debug-info',
                    'label' => __('Debug Info', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--alert',
                ],
                [
                    'key' => 'tools',
                    'label' => __('Tools', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--settings',
                ],
            ],
            'url' => admin_url('admin.php?page=' . self::PAGE),
            'selected' => $this->tab,
        ];

        return apply_filters('DayTidy/F__DayTidy/HelpSupport__tabs/tabs', $tabs);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function faqItems(): array
    {
        $items = [
            [
                'question' => __('Why are bookings not appearing?', 'daytidy'),
                'answer' => __('Check that the offering is published, sessions exist, resources are available, and the booking module is enabled. Then review System Status for database or cron warnings.', 'daytidy'),
            ],
            [
                'question' => __('Why are scheduled sessions or background tasks delayed?', 'daytidy'),
                'answer' => __('DayTidy relies on WordPress cron. If WP-Cron is disabled or a DayTidy cron hook is missing, configure a real server cron or reactivate DayTidy to reschedule hooks.', 'daytidy'),
            ],
            [
                'question' => __('Why are notification emails not being delivered?', 'daytidy'),
                'answer' => __('Confirm that notifications are enabled, the template has recipients, and the site can send WordPress emails. SMTP or host mail logs may be needed for delivery failures outside DayTidy.', 'daytidy'),
            ],
            [
                'question' => __('Why are payments not available during checkout?', 'daytidy'),
                'answer' => __('Verify the payment method, gateway status, and required gateway credentials. The System Status tab reports whether enabled gateways are missing required configuration.', 'daytidy'),
            ],
            [
                'question' => __('What should I do after a database warning?', 'daytidy'),
                'answer' => __('Copy the Debug Info and contact support before manually changing tables. Database warnings may affect bookings, payments, resources, and reports.', 'daytidy'),
            ],
            [
                'question' => __('Why does the admin UI look incomplete?', 'daytidy'),
                'answer' => __('Missing built assets can break scripts or styles. Rebuild assets in development or reinstall the plugin package if System Status reports missing dist files.', 'daytidy'),
            ],
        ];

        return apply_filters('DayTidy/F__DayTidy/HelpSupport__faq/items', $items);
    }

    /**
     * @return array<string, string>
     */
    public function links(): array
    {
        return [
            'documentation' => 'https://docs.webilia.com/daytidy/',
            'support' => 'https://daytidy.com/support/',
            'github_issue' => 'https://github.com/webilia/daytidy/issues/69',
        ];
    }
}
