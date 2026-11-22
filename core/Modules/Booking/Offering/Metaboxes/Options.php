<?php
namespace DayTidy\Modules\Booking\Offering\Metaboxes;

use DayTidy\Data\BookingMethods;
use DayTidy\Data\OfferingTypes;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use Webilia\WP\Metadata\Post as PostMeta;

class Options extends BaseMetabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_booking_options',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Booking Options', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();

        // Booking Options
        $options = $this->getOptions($data);

        // Labels
        $labels = OfferingTypes::labels((string) Arr::ternary($data, 'daytidy_offering_type', OfferingTypes::DEFAULT));
        $booking_method_labels = [];
        foreach (OfferingTypes::allLabels() as $type => $type_labels)
        {
            $booking_method_labels[$type] = BookingMethods::get($type_labels);
        }

        return $this->render('metaboxes.offering.booking-options', compact(
            'post_id', 'metabox', 'data', 'options', 'labels', 'booking_method_labels'
        ));
    }

    /**
     * Get options
     *
     * @param mixed[] $data
     * @return mixed[]
     */
    private function getOptions(array $data): array
    {
        // Booking Options
        return Arr::ternary($data, 'daytidy_booking', []);
    }
}
