<?php
namespace DayTidy\Modules;

use DayTidy\Config;
use DayTidy\Modules;
use DayTidy\Interfaces\Module as ModuleInterface;
use Webilia\WP\Interfaces\Initiable;

class Loader implements Initiable
{
    public function init(): void
    {
        /**
         * Init Modules
         *
         * The hook should be plugins_loaded otherwise other add-ons cannot register their modules
         */
        add_action('plugins_loaded', [$this, 'fire']);
    }

    public function fire(): void
    {
        // Get all Modules
        $modules = Modules::get();

        // Config
        $config = Config::modules();

        foreach ($modules as $module)
        {
            // Not Module
            if (!$module instanceof ModuleInterface) continue;

            // Module is Enabled
            if ($module->enabled($config)) $module->on();
            // Module is Disabled
            else $module->off();

            // Any Situations
            $module->always();
        }
    }
}
