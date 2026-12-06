<?php
namespace DayTidy\Modules\Offering\Core\Metaboxes;

use DayTidy\Assets;
use DayTidy\Modules\Offering\Core\Handlers\AjaxHandlerTaxonomyPool;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Modules\Offering\Core\Handlers\AjaxHandlerPreview;
use DayTidy\Modules\Offering\Host\Metaboxes\Pool as HostPoolMetabox;
use DayTidy\Modules\Offering\Location\Metaboxes\Pool as LocationPoolMetabox;
use DayTidy\Modules\Offering\Core\Metaboxes\Schedule as ScheduleMetabox;
use DayTidy\Modules\Offering\Core\Metaboxes\Settings as SettingsMetabox;
use DayTidy\Posts\Offering;
use DayTidy\TabSections;
use Webilia\WP\Metadata\Post as PostMeta;

class Details extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_offering_details',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function init(): void
    {
        parent::init();

        // Sessions Preview Ajax
        new AjaxHandlerPreview();

        // Taxonomy Pool
        new AjaxHandlerTaxonomyPool();
    }

    public function title(): string
    {
        return esc_html__('Offering', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Editor Assets
        (new Assets())->editor();

        // Tabs
        $tabs = $this->tabs();
        $tab_sections = TabSections::split($tabs['tabs'], $this->moreOptionKeys());
        $more_options_open = TabSections::contains($tab_sections['more'], $tabs['selected']);

        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();

        return self::render('metaboxes.offering.details', compact('post_id', 'tabs', 'tab_sections', 'more_options_open', 'metabox', 'data'));
    }

    /** @return string[] */
    public function moreOptionKeys(): array
    {
        return ['presenter', 'sponsor', 'settings', 'agenda'];
    }

    /**
     * @return mixed[]
     */
    public function tabs(): array
    {
        $schedule = new ScheduleMetabox($this->post_type);
        $settings = new SettingsMetabox($this->post_type);
        $host = new HostPoolMetabox($this->post_type);
        $location = new LocationPoolMetabox($this->post_type);

        $tabs = [
            'tabs' => [
                [
                    'key' => 'schedule',
                    'label' => esc_html__('Schedule', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--time-half-pass',
                    'callback' => [$schedule, 'output'],
                ],
                [
                    'key' => 'host',
                    'label' => esc_html__('Hosts', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--account',
                    'callback' => [$host, 'output'],
                ],
                [
                    'key' => 'location',
                    'label' => esc_html__('Locations', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--map-pinpoint',
                    'callback' => [$location, 'output'],
                ],
            ],
            'url' => '#',
            'selected' => 'schedule',
        ];

        // Include settings tab if it has content
        if ($settings->status())
        {
            $tabs['tabs'][] = [
                'key' => 'settings',
                'label' => esc_html__('Settings', 'daytidy'),
                'icon' => 'wui-icon daytidy-admin-icon wui-icon--settings',
                'callback' => [$settings, 'output'],
            ];
        }

        return apply_filters('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Details__tabs/tabs', $tabs, $this);
    }
}
