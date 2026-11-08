<?php
namespace DayTidy\Modules\DisplayViews\Metaboxes;

use DayTidy\Metabox;
use DayTidy\Posts\View;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use Webilia\WP\Interfaces\PostType;

class Shortcode extends Metabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_view_shortcode',
            'PT' => View::PT,
            'post_type' => $post_type,
            'context' => self::CONTEXT_SIDE,
            'priority' => self::PRIORITY_LOW,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Shortcode', 'daytidy');
    }

    public function output(int $post_id): string
    {
        $shortcode = $post_id > 0 ? '[daytidy id="' . $post_id . '"]' : '';

        return self::render('metaboxes.view.shortcode', compact('shortcode'));
    }
}
