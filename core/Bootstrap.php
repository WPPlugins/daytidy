<?php
namespace DayTidy;

use DayTidy\Db\CreateTables;
use DayTidy\AgentAccess\Endpoints;
use DayTidy\Admin\CatalogEdits;
use DayTidy\Admin\CommandSearch;
use DayTidy\Admin\DashboardWidget;
use DayTidy\Db\SessionScheduler;
use DayTidy\Modules\Loader as ModuleLoader;
use DayTidy\Onboarding\Module as OnboardingModule;
use DayTidy\Plugin\ActionLinks;
use DayTidy\Plugin\Engagement;
use DayTidy\Plugin\Requirements;
use DayTidy\Plugin\Hooks as PluginHooks;
use DayTidy\Plugin\Profile;
use DayTidy\Plugin\Privacy;
use DayTidy\Licensing\Bootstrap as LicensingBootstrap;
use Webilia\WP\LifeCycle;
use DayTidy\Taxonomy\Metabox as TaxonomyMetabox;

class Bootstrap
{
    /**
     * Constructor
     */
    public function __construct()
    {
        // Plugin Activation / Deactivation / Uninstall
        $hooks = new PluginHooks();

        // Display Flash Messages
        $flash = new FlashMessage();
        $flash->init();

        // Meet Requirements or Deactivate
        if (!Requirements::meet($flash))
        {
            $hooks->deactivate();
            return;
        }

        // Utils
        $this->utils();

        // Ensure DayTidy cron jobs are scheduled after all plugins are loaded
        add_action('init', [PluginHooks::class, 'scheduleCrons'], 10, 0);

        // Flush WordPress rewrite rules only if needed
        RewriteRules::flush();

        // Plugin
        $this->plugin();

        // Features
        $this->features();

        // Modules
        $this->modules();

        // Add-ons
        $this->addons();
    }

    private function utils(): void
    {
        // WordPress Life Cycle
        (new LifeCycle())->init();

        // WordPress Kses
        (new Kses())->init();

        // Assets
        (new Assets())->init();
        (new Widgets\Blocks())->init();

        // Taxonomy Metaboxes
        (new TaxonomyMetabox())->init();

        // Shared AJAX handlers
        new Ajax\Autosuggest();
    }

    private function plugin(): void
    {
        // The version-gated check covers first activation and schema-only plugin updates.
        add_action('admin_init', [CreateTables::class, 'ensureSchema']);
        add_action('admin_init', [Capabilities::class, 'maybeSync']);

        // Action Links
        (new ActionLinks())->init();

        // I18n
        (new I18n())->init();

        // Queue engagement before the shared package init hooks run.
        Engagement::register();

        (new LicensingBootstrap())->init();

        // Privacy tools
        (new Privacy())->init();

        (new Endpoints())->init();
        (new CommandSearch())->init();
        (new CatalogEdits())->init();

        // Native WordPress Dashboard news and ads
        (new DashboardWidget())->init();
    }

    private function features(): void
    {
        // Onboarding
        (new OnboardingModule())->init();

        // Frontend Admin Bar
        Bar::instance()->init();

        // Menus
        (new Menus())->init();

        // Session Scheduler
        (new SessionScheduler())->init();
    }

    private function modules(): void
    {
        // Modules
        (new ModuleLoader())->init();
    }

    /**
     * Initialize Add-ons
     * @return void
     */
    private function addons(): void
    {
        do_action('DayTidy/A__DayTidy/Bootstrap__addons/init');
    }
}
