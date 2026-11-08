<?php
namespace DayTidy\Modules\Notifications\Metaboxes;

use DayTidy\Metabox as BaseMetabox;
use DayTidy\Modules\Notifications\Registry;
use DayTidy\Posts\Notification;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use Webilia\WP\Interfaces\PostType;

class Placeholders extends BaseMetabox implements MetaboxInterface
{
    /**
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_notification_placeholders',
            'PT' => Notification::PT,
            'post_type' => $post_type,
            'context' => self::CONTEXT_SIDE,
            'priority' => self::PRIORITY_LOW,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Placeholders', 'daytidy');
    }

    public function output(int $post_id): string
    {
        $placeholders = Registry::placeholders();

        return self::render('metaboxes.notification.placeholders', compact('placeholders'));
    }
}
