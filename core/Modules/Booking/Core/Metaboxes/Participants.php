<?php
namespace DayTidy\Modules\Booking\Core\Metaboxes;

use Webilia\UI\Notice;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Posts\Booking;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;

class Participants extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_booking_participants',
            'PT' => Booking::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Participants', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Booking Entity
        $booking = new BookingEntity($post_id);

        // Draft Booking
        $data = $booking->getData();
        if (!$booking->offering())
        {
            return '<div class="wui daytidy-ui">' . Notice::render(['tone' => 'warning', 'message' => __('Booking participant data is not available yet.', 'daytidy')]) . '</div>';
        }

        // Data
        $participants = $data->getMappedParticipants(true);

        return self::render('metaboxes.booking.participants', compact(
            'post_id',
            'metabox',
            'booking',
            'data',
            'participants',
        ));
    }
}
