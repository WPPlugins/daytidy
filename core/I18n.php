<?php
namespace DayTidy;

use Webilia\WP\Interfaces\Initiable;
use DayTidy\Plugin\Profile;
use Webilia\WP\File;
use Webilia\WP\Interfaces\PluginProfile;

class I18n implements Initiable
{
    protected PluginProfile $profile;

    protected string $textdomain = 'daytidy';

    /**
     * Constructor
     * @param PluginProfile|null $profile
     */
    public function __construct(?PluginProfile $profile = null)
    {
        $this->profile = $profile ?: Profile::getInstance();
    }

    public function init(): void
    {
        // Register Language Files
        add_action('init', [$this, 'loadLanguages']);
    }

    public function loadLanguages(): void
    {
        // File Library
        $file = new File();

        // Get current locale
        $locale = apply_filters('plugin_locale', get_locale(), $this->textdomain);

        // WordPress' language directory /wp-content/languages/daytidy-en_US.mo
        $path = WP_LANG_DIR . '/'.$this->textdomain.'-' . $locale . '.mo';

        // If language file exists on WordPress language directory use it
        if ($file->exists($path))
        {
            load_textdomain($this->textdomain, $path);
        }

        $bundled = dirname($this->profile->basename()) . '/i18n/languages';
        load_plugin_textdomain($this->textdomain, false, $bundled);
    }

    /**
     * @param string $locale
     * @return void
     */
    public static function set(string $locale): void
    {
        // WPML
        if (class_exists('SitePress'))
        {
            global $sitepress;

            do_action('wpml_switch_language', $locale);
            $sitepress->switch_lang($locale);
        }
    }

    /**
     * @return array<string>
     */
    public static function languages(): array
    {
        // WPML
        if (class_exists('SitePress'))
        {
            global $sitepress;
            $langs = [];

            $languages = $sitepress->get_active_languages();
            foreach ($languages as $language) $langs[] = $language['code'];

            return $langs;
        }
        // Polylang
        else if (function_exists('pll_languages_list')) return pll_languages_list();
        else return [];
    }
}
