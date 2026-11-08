<?php
namespace DayTidy\SingleOffering;

use DayTidy\SingleOffering\Elements\ContentElement;
use DayTidy\SingleOffering\Elements\FeaturedImageElement;
use DayTidy\SingleOffering\Elements\SegmentElement;
use DayTidy\SingleOffering\Elements\TaxonomiesElement;
use DayTidy\SingleOffering\Elements\TitleElement;
use DayTidy\SingleOffering\Styles\Style1;
use DayTidy\SingleOffering\Styles\Style2;
use DayTidy\Segments\Offering\Agenda;
use DayTidy\Segments\Offering\Booking;
use DayTidy\Segments\Offering\Cost;
use DayTidy\Segments\Offering\Hosts;
use DayTidy\Segments\Offering\InfoLink;
use DayTidy\Segments\Offering\Locations;
use DayTidy\Segments\Offering\OfferingData;
use DayTidy\Segments\Offering\Schedule;
use DayTidy\Segments\Offering\Sessions;

class Registry
{
    const DEFAULT_STYLE = 'style1';

    /**
     * @return array<string, array<string, string>>
     */
    public static function styles(): array
    {
        $styles = [
            self::DEFAULT_STYLE => [
                'label' => esc_html__('Style 1', 'daytidy'),
                'class' => Style1::class,
            ],
            'style2' => [
                'label' => esc_html__('Style 2', 'daytidy'),
                'class' => Style2::class,
            ],
        ];

        return apply_filters('DayTidy/F__DayTidy/SingleOffering__styles/styles', $styles);
    }

    public static function hasStyle(string $style): bool
    {
        $styles = self::styles();

        return isset($styles[$style]) && !empty($styles[$style]['class']) && class_exists($styles[$style]['class']);
    }

    /**
     * @return array<string, string>
     */
    public static function styleOptions(bool $include_inherit = false): array
    {
        $options = [];

        if ($include_inherit)
        {
            $options[''] = esc_html__('Inherit Global', 'daytidy');
        }

        foreach (self::styles() as $key => $style)
        {
            $options[$key] = (string) ($style['label'] ?? $key);
        }

        return $options;
    }

    /**
     * @return array<string, Elements\ElementInterface>
     */
    public static function elements(): array
    {
        $elements = [
            'featured_image' => new FeaturedImageElement(),
            'title' => new TitleElement(),
            'taxonomies' => new TaxonomiesElement(),
            'schedule' => new SegmentElement('schedule', esc_html__('Schedule', 'daytidy'), Schedule::class, 'offering/core', false),
            'cost' => new SegmentElement('cost', esc_html__('Cost', 'daytidy'), Cost::class, 'offering/cost', false),
            'content' => new ContentElement(),
            'offering_data' => new SegmentElement('offering_data', esc_html__('Offering Data', 'daytidy'), OfferingData::class),
            'agenda' => new SegmentElement('agenda', esc_html__('Agenda', 'daytidy'), Agenda::class, 'offering/agenda'),
            'sessions' => new SegmentElement('sessions', esc_html__('Sessions', 'daytidy'), Sessions::class),
            'locations' => new SegmentElement('locations', esc_html__('Locations', 'daytidy'), Locations::class),
            'hosts' => new SegmentElement('hosts', esc_html__('Hosts', 'daytidy'), Hosts::class),
            'infolink' => new SegmentElement('infolink', esc_html__('Information Link', 'daytidy'), InfoLink::class, 'offering/info_link'),
            'booking' => new SegmentElement('booking', esc_html__('Booking', 'daytidy'), Booking::class, 'booking/core', false),
        ];

        return apply_filters('DayTidy/F__DayTidy/SingleOffering__elements/elements', $elements);
    }

    /**
     * @return array<string, mixed[]>
     */
    public static function presets(): array
    {
        $presets = [
            'embedded_booking' => [
                'label' => esc_html__('Embedded Booking', 'daytidy'),
                'description' => esc_html__('For one-offering businesses that place the booking form on a homepage or custom page.', 'daytidy'),
                'mode' => Config::MODE_CUSTOM_TARGET,
                'target_type' => Config::TARGET_NONE,
                'enabled' => [
                    'booking',
                    'infolink',
                ],
                'order' => [
                    'booking',
                    'infolink',
                    'content',
                    'schedule',
                    'cost',
                    'offering_data',
                ],
            ],
            'service_appointment' => [
                'label' => esc_html__('Service / Appointment', 'daytidy'),
                'description' => esc_html__('For service catalogs, consultants, barbershops, clinics, and appointment-led bookings.', 'daytidy'),
                'mode' => Config::MODE_GENERATED,
                'target_type' => Config::TARGET_NONE,
                'enabled' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'schedule',
                    'cost',
                    'content',
                    'offering_data',
                    'locations',
                    'hosts',
                    'booking',
                    'infolink',
                ],
                'order' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'schedule',
                    'cost',
                    'booking',
                    'content',
                    'offering_data',
                    'locations',
                    'hosts',
                    'infolink',
                ],
            ],
            'event_ticketing' => [
                'label' => esc_html__('Event / Ticketing', 'daytidy'),
                'description' => esc_html__('For public event detail pages with agenda, presenters, sponsors, and ticketing.', 'daytidy'),
                'mode' => Config::MODE_GENERATED,
                'target_type' => Config::TARGET_NONE,
                'enabled' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'schedule',
                    'cost',
                    'content',
                    'agenda',
                    'sessions',
                    'locations',
                    'hosts',
                    'presenters',
                    'sponsors',
                    'booking',
                    'infolink',
                ],
                'order' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'schedule',
                    'cost',
                    'content',
                    'agenda',
                    'booking',
                    'sessions',
                    'locations',
                    'hosts',
                    'presenters',
                    'sponsors',
                    'infolink',
                ],
            ],
            'class_tour' => [
                'label' => esc_html__('Class / Tour', 'daytidy'),
                'description' => esc_html__('For session-focused offerings where dates, departures, agenda, and registration matter most.', 'daytidy'),
                'mode' => Config::MODE_GENERATED,
                'target_type' => Config::TARGET_NONE,
                'enabled' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'schedule',
                    'content',
                    'agenda',
                    'sessions',
                    'locations',
                    'hosts',
                    'booking',
                    'infolink',
                ],
                'order' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'schedule',
                    'booking',
                    'content',
                    'agenda',
                    'sessions',
                    'locations',
                    'hosts',
                    'infolink',
                ],
            ],
            'directory' => [
                'label' => esc_html__('Directory / Multi-business', 'daytidy'),
                'description' => esc_html__('For provider, venue, or multi-business pages where discovery details matter more than booking.', 'daytidy'),
                'mode' => Config::MODE_GENERATED,
                'target_type' => Config::TARGET_NONE,
                'enabled' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'content',
                    'offering_data',
                    'locations',
                    'hosts',
                    'presenters',
                    'sponsors',
                    'infolink',
                ],
                'order' => [
                    'featured_image',
                    'title',
                    'taxonomies',
                    'content',
                    'offering_data',
                    'locations',
                    'hosts',
                    'presenters',
                    'sponsors',
                    'infolink',
                    'booking',
                ],
            ],
        ];

        return apply_filters('DayTidy/F__DayTidy/SingleOffering__presets/presets', $presets);
    }
}
