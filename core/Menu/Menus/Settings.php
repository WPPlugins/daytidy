<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Config;
use DayTidy\Data\GeneralSettings;
use DayTidy\Menu\Menus\Settings\Ajax\AjaxHandlerModuleOptions;
use DayTidy\Menu\Menus\Settings\Ajax\AjaxHandlerSettings;
use DayTidy\Menu\Menus\Settings\Ajax\AjaxHandlerCustomization;
use DayTidy\Menu\Menus\Settings\Ajax\AjaxHandlerModuleCategory;
use DayTidy\Menu\Menus\Settings\Ajax\AjaxHandlerModules;
use DayTidy\Menu\Menus\Settings\Forms\Currency as CurrencyForm;
use DayTidy\Menu\Menus\Settings\Forms\DataRetention as DataRetentionForm;
use DayTidy\Menu\Menus\Settings\Forms\DateTimeFormats;
use DayTidy\Menu\Menus\Settings\Forms\Modules as ModulesForm;
use Webilia\WP\Interfaces\Initiable;
use DayTidy\Menu\Base;
use DayTidy\Modules;
use DayTidy\Options\LastModuleCategory;

class Settings extends Base implements Initiable
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_SETTINGS,
            'slug' => 'daytidy-settings',
            'callback' => [$this, 'output'],
            'position' => 7,
        ]);

        // Current Tab
        $this->tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'general';
    }

    public function label(): string
    {
        return esc_html__('Settings', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Settings', 'daytidy');
    }

    public function init(): void
    {
        // Save Settings
        new AjaxHandlerSettings();

        // Save Customization
        new AjaxHandlerCustomization();

        // Save Modules
        new AjaxHandlerModules();

        // Save Last Module Category
        new AjaxHandlerModuleCategory();

        // Module Options
        new AjaxHandlerModuleOptions();

        // Date & Time Formats
        (new DateTimeFormats())->init();

        // Currency Form
        (new CurrencyForm())->init();

        // Data Retention Form
        (new DataRetentionForm())->init();

        // Module Forms
        (new ModulesForm())->init();
    }

    /**
     * To print the menu content
     * @return void
     */
    public function output(): void
    {
        // Setting Tabs
        $tabs = $this->tabs();

        // General
        if ($this->tab === 'general')
        {
            // Current Options
            $settings = Config::general();

            // Forms to be Displayed
            $accordions = $this->accordions($settings);

            // Render Content
            $content = $this->view()->render('menus.settings.tabs.general', compact('settings', 'accordions', 'tabs'));
        }
        else if ($this->tab === 'modules')
        {
            // Current Options
            $config = Config::modules();

            // Modules
            $modules = Modules::get();
            $featured_modules = [];
            $other_modules = [];

            foreach ($modules as $module)
            {
                if ($module->featured) $featured_modules[] = $module;
                else $other_modules[] = $module;
            }

            $modules = array_merge($featured_modules, $other_modules);

            // Categories
            $categories = Modules::categories();

            // Current Category
            $current = (new LastModuleCategory())->get();

            // Render Content
            $content = $this->render('menus.settings.tabs.modules', compact(
                'config', 'modules', 'categories', 'current'
            ));
        }
        else if ($this->tab === 'customization')
        {
            $settings = Config::general();
            $content = $this->render('menus.settings.tabs.customization', compact('settings'));
        }
        // Third Party Tabs
        else $content = apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings__output/content', '', $this);

        $header_submenus = [];

        $this->print('menus.settings.tpl', compact('tabs', 'content', 'header_submenus'));
    }

    /**
     * @return mixed[]
     */
    public function tabs(): array
    {
        $tabs = [
            'tabs' => [
                [
                    'key' => 'general',
                    'label' => esc_html__('General', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--general',
                ],
                [
                    'key' => 'modules',
                    'label' => esc_html__('Modules', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--plug',
                ],
                [
                    'key' => 'customization',
                    'label' => esc_html__('Customization', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--customizer',
                ],
            ],
            'url' => admin_url('admin.php?page=daytidy-settings'),
            'selected' => $this->tab
        ];

        return apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings__tabs/tabs', $tabs);
    }

    /**
     * Get Setting Accordions
     *
     * @param GeneralSettings $settings
     * @return mixed[]
     */
    public function accordions(GeneralSettings $settings): array
    {
        return apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings__accordions/accordions', [], $settings);
    }
}
