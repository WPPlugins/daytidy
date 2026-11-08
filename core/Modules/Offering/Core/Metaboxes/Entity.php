<?php
namespace DayTidy\Modules\Offering\Core\Metaboxes;

use stdClass;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use Webilia\WP\Metadata\Post as PostMeta;

class Entity extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_offering_entity',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Entity', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();

        // Post
        $post = $post_id ? get_post($post_id) : new stdClass();

        return self::render('metaboxes.offering.entity', compact(
            'post_id',
            'metabox',
            'data',
            'post',
        ));
    }
}
