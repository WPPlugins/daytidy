<?php
namespace DayTidy\Modules\Offering\Core\Metaboxes;

use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use Webilia\WP\Metadata\Post as PostMeta;

class Settings extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_offering_settings',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Settings', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();

        return self::render('metaboxes.offering.settings', compact(
            'post_id',
            'metabox',
            'data',
        ));
    }

    /**
     * Status of Settings Metabox
     *
     * @return mixed
     */
    public function status()
    {
        return apply_filters('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Settings__status/status', false);
    }
}
