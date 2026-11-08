<?php
namespace DayTidy\Modules\Booking\Core\Metaboxes;

use DayTidy\Assets;
use DayTidy\Posts\Booking;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Entities\Booking as BookingEntity;

class Status extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_booking_status',
            'PT' => Booking::PT,
            'post_type' => $post_type,
            'context' => self::CONTEXT_SIDE,
            'priority' => self::PRIORITY_LOW
        ]);
    }

    public function title(): string
    {
        return esc_html__('Status', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Editor Assets
        (new Assets())->editor();

        if (trim((string) get_post_meta($post_id, 'daytidy_booking', true)) === '')
        {
            return '<p class="description">' . esc_html__('Statuses are selected in the manual booking wizard.', 'daytidy') . '</p>';
        }

        // Metabox
        $metabox = $this;

        // Booking
        $booking = new BookingEntity($post_id);

        return self::render('metaboxes.booking.status', compact('post_id', 'metabox', 'booking'));
    }
}
