<?php
namespace DayTidy\Modules\Offering\Agenda\Metaboxes;

use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use Webilia\WP\Metadata\Post as PostMeta;

class Agenda extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_offering_agenda',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Offering Agenda', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();

        // Agenda
        $agenda = Arr::ternary($data, 'daytidy_agenda', []);

        return self::render('metaboxes.offering.agenda', compact(
            'post_id','metabox', 'agenda', 'data'
        ));
    }
}
