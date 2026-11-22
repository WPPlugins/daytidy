<?php
namespace DayTidy\Plugin;

use Webilia\WP\Interfaces\PluginProfile;
use Webilia\WP\Singleton;

class Profile extends Singleton implements PluginProfile
{
    protected static ?Profile $instance = null;

    protected string $path;

    protected string $basename;

    protected string $dirname;

    protected string $url;

    protected string $version = '1.1.0';

    /**
     * Constructor
     */
    protected function __construct()
    {
        parent::__construct();

        $this->path = dirname(__DIR__, 2);
        $this->basename = plugin_basename($this->path . '/daytidy.php');
        $this->dirname = basename($this->path);
        $this->url = plugins_url($this->dirname);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basename(): string
    {
        return $this->basename;
    }

    public function dirname(): string
    {
        return $this->dirname;
    }

    public function url(): string
    {
        return $this->url;
    }

    public function version(): string
    {
        return $this->version;
    }
}
