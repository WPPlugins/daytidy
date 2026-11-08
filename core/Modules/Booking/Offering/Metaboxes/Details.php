<?php
namespace DayTidy\Modules\Booking\Offering\Metaboxes;

use DayTidy\Data\OfferingTypes;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use DayTidy\Modules\Booking\Offering\Metaboxes\OfferingOptions as OfferingOptionsMetabox;
use DayTidy\Modules\Booking\Offering\Metaboxes\Options as BookingOptionsMetabox;
use DayTidy\Modules\Booking\Offering\Metaboxes\Form as FormsMetabox;
use Webilia\WP\Metadata\Post as PostMeta;

class Details extends BaseMetabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_booking_details',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Booking', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Tabs
        $tabs = $this->tabs($post_id);

        // Metabox
        $metabox = $this;

        return $this->render('metaboxes.offering.booking', compact('post_id', 'tabs', 'metabox'));
    }

    public function stackedOutput(int $post_id): string
    {
        // Tabs
        $tabs = $this->tabs($post_id);

        // Metabox
        $metabox = $this;

        return $this->render('metaboxes.offering.booking-stacked', compact('post_id', 'tabs', 'metabox'));
    }

    /**
     * @return mixed[]
     */
    public function tabs(int $post_id = 0): array
    {
        $offering_options = new OfferingOptionsMetabox($this->post_type);
        $booking_options = new BookingOptionsMetabox($this->post_type);
        $forms = new FormsMetabox($this->post_type);
        $data = (new PostMeta($post_id))->all();
        $labels = OfferingTypes::labels((string) ($data['daytidy_offering_type'] ?? OfferingTypes::DEFAULT));

        $tabs = [
            'tabs' => [
                [
                    'key' => 'offering_options',
                    'label' => '<span class="daytidy-offering-option-label" data-daytidy-offering-label="option_plural">' . esc_html($labels['option_plural']) . '</span>',
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--ticket',
                    'callback' => [$offering_options, 'output']
                ],
                [
                    'key' => 'booking_options',
                    'label' => esc_html__('Booking Options', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--toggle-on',
                    'callback' => [$booking_options, 'output']
                ],
                [
                    'key' => 'booking_forms',
                    'label' => esc_html__('Forms', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--file-edit-pencil',
                    'callback' => [$forms, 'output']
                ],
            ],
            'url' => '#',
            'selected' => 'offering_options'
        ];

        return apply_filters('DayTidy/F__DayTidy/Modules/Booking/Offering/Metaboxes/Details__tabs/tabs', $tabs, $this);
    }
}
