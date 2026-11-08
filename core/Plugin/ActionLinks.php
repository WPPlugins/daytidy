<?php
namespace DayTidy\Plugin;

use Webilia\WP\Interfaces\Initiable;
use Webilia\WP\Interfaces\PluginProfile;

class ActionLinks implements Initiable
{
    protected ?PluginProfile $profile;

    /**
     * Constructor
     * @param PluginProfile|null $profile
     */
    public function __construct(?PluginProfile $profile = null)
    {
        $this->profile = $profile ? $profile : Profile::getInstance();
    }

    public function init(): void
    {
        // Add Action Links
        add_filter('plugin_action_links_' . $this->profile->basename(), [$this, 'links']);
    }

    /**
     * @param array<string> $links
     * @return array<string>
     */
    public function links(array $links): array
    {
        $links[] = '<a href="' . esc_url(admin_url('/admin.php?page=daytidy-settings')) . '">' . esc_html__('Settings', 'daytidy') . '</a>';
        return apply_filters('DayTidy/F__DayTidy/Plugin/ActionLinks__links/links', $links);
    }
}
