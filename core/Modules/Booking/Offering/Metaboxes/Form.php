<?php
namespace DayTidy\Modules\Booking\Offering\Metaboxes;

use DayTidy\Config;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use Webilia\WP\Metadata\Post as PostMeta;

class Form extends BaseMetabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_booking_form',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Booking Form', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();

        // Booking Forms
        [$fields, $options] = (new \DayTidy\Entities\Offering($post_id, Config::general()))
            ->getBookingFields(true);

        // Inherit from global options
        $inherit = isset($options['inherit_fields_from_global_options']) ? (int) $options['inherit_fields_from_global_options'] : 1;

        return $this->render('metaboxes.offering.booking-forms', compact(
            'post_id', 'metabox', 'data', 'fields', 'inherit', 'options'
        ));
    }
}
