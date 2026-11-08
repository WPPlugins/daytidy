<?php
namespace DayTidy\Modules\Booking\Core\Metaboxes;

use DayTidy\Assets;
use DayTidy\Modules\Booking\Core\Metaboxes\Data as DataMetabox;
use DayTidy\Modules\Booking\Core\Metaboxes\Participants as ParticipantsMetabox;
use DayTidy\Modules\Booking\Core\ManualBooking\Renderer as ManualBookingRenderer;
use DayTidy\Modules\Booking\Core\Reschedule\Renderer as RescheduleRenderer;
use DayTidy\Posts\Booking;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Entities\Booking as BookingEntity;

class Details extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_booking_details',
            'PT' => Booking::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Booking', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Editor Assets
        (new Assets())->editor();

        if (!$this->hasBookingData($post_id))
        {
            return (new ManualBookingRenderer())->initial($post_id);
        }

        // Tabs
        $tabs = $this->tabs($post_id);

        // Metabox
        $metabox = $this;

        return self::render('metaboxes.booking.details', compact('post_id', 'tabs', 'metabox'));
    }

    /**
     * @return mixed[]
     */
    public function tabs(int $post_id): array
    {
        // Booking Entity
        $booking = new BookingEntity($post_id);

        // Data Metabox
        $data = new DataMetabox($this->post_type);

        // Participants Metabox
        $participants = new ParticipantsMetabox($this->post_type);

        $tabs = [
            'tabs' => [
                [
                    'key' => 'data',
                    'label' => esc_html__('Data', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--layout',
                    'callback' => [$data, 'output'],
                ],
                [
                    'key' => 'participants',
                    // translators: Placeholder values.
                    'label' => sprintf(esc_html__('Participants (%s)', 'daytidy'), $booking->getData()->getTotalParticipants()),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--group-items',
                    'callback' => [$participants, 'output'],
                ],
                [
                    'key' => 'reschedule',
                    'label' => esc_html__('Reschedule', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--reset',
                    'callback' => [new RescheduleRenderer(), 'initial'],
                ],
                [
                    'key' => 'admin',
                    'label' => esc_html__('Customer & Notes', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--identity-card',
                    'callback' => [new ManualBookingRenderer(), 'edit'],
                ],
            ],
            'url' => '#',
            'selected' => 'data',
        ];

        return apply_filters('DayTidy/F__DayTidy/Modules/Booking/Core/Metaboxes/Details__tabs/tabs', $tabs, $this);
    }

    private function hasBookingData(int $post_id): bool
    {
        return trim((string) get_post_meta($post_id, 'daytidy_booking', true)) !== '';
    }
}
