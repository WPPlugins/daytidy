<?php
namespace DayTidy\Widgets;

use DayTidy\Data\BookingMethods;
use DayTidy\Data\BookingProgressStyles;
use DayTidy\DisplayViews\Shortcode as SavedView;
use DayTidy\Modules\Booking\CustomerPortal\Shortcode as Portal;
use DayTidy\Segments\Offering\Agenda;
use DayTidy\Segments\Offering\Booking;
use DayTidy\Segments\Offering\Cost;
use DayTidy\Segments\Offering\Hosts;
use DayTidy\Segments\Offering\InfoLink;
use DayTidy\Segments\Offering\Locations;
use DayTidy\Segments\Offering\OfferingData;
use DayTidy\Segments\Offering\Schedule;
use DayTidy\Segments\Offering\Sessions;
use Closure;

final class Registry
{
    /** @return array<string, Definition> */
    public static function all(): array
    {
        static $widgets;
        if ($widgets !== null) return $widgets;

        $catalog = [
            new Definition('featured-image', __('Featured Image', 'daytidy'), self::render('image'), ['legacyElement' => 'featured_image']),
            new Definition('title', __('Title', 'daytidy'), self::render('title'), [
                'legacyElement' => 'title', 'controls' => [
                    'level' => ['type' => 'integer', 'default' => 1, 'enum' => [1, 2, 3, 4, 5, 6], 'label' => __('Heading level', 'daytidy')],
                ],
            ]),
            new Definition('taxonomies', __('Categories, Tags and Labels', 'daytidy'), self::render('taxonomies'), [
                'legacyElement' => 'taxonomies', 'controls' => [
                    'taxonomy' => self::choice(__('Taxonomies', 'daytidy'), '', [
                        '' => __('All', 'daytidy'), 'categories' => __('Categories', 'daytidy'),
                        'tags' => __('Tags', 'daytidy'), 'labels' => __('Labels', 'daytidy'),
                    ]),
                ],
            ]),
            self::segment('schedule', __('Schedule', 'daytidy'), Schedule::class, 'offering/core', 'schedule', false),
            self::segment('price', __('Price', 'daytidy'), Cost::class, 'offering/cost', 'cost', false),
            new Definition('description', __('Description', 'daytidy'), self::render('description'), ['legacyElement' => 'content']),
            self::segment('offering-data', __('Offering Data', 'daytidy'), OfferingData::class, 'offering/core', 'offering_data'),
            self::segment('agenda', __('Agenda', 'daytidy'), Agenda::class, 'offering/agenda', 'agenda'),
            self::segment('upcoming-sessions', __('Upcoming Sessions', 'daytidy'), Sessions::class, 'offering/core', 'sessions'),
            self::segment('locations', __('Locations', 'daytidy'), Locations::class, 'offering/core', 'locations'),
            self::segment('hosts', __('Hosts', 'daytidy'), Hosts::class, 'offering/core', 'hosts'),
            self::segment('information-link', __('Information Link', 'daytidy'), InfoLink::class, 'offering/info_link', 'infolink'),
            self::segment('booking-form', __('Booking Form', 'daytidy'), Booking::class, 'booking/core', 'booking', false, [
                'layout' => self::choice(__('Layout', 'daytidy'), 'form', ['form' => __('Form only', 'daytidy'), 'default' => __('With offering overview', 'daytidy')]),
                'method' => self::choice(__('Booking method', 'daytidy'), '', ['' => __('Use offering setting', 'daytidy')] + BookingMethods::get()),
                'intro' => self::choice(__('Introduction', 'daytidy'), '1', [1 => __('Show', 'daytidy'), 0 => __('Hide', 'daytidy')]),
                'progress' => self::choice(__('Progress style', 'daytidy'), '', ['' => __('Use offering setting', 'daytidy')] + BookingProgressStyles::get()),
            ]),
            new Definition('pricing-options', __('Pricing Options', 'daytidy'), self::render('pricing'), ['module' => 'offering/cost']),
            new Definition('duration', __('Duration', 'daytidy'), self::render('duration'), ['module' => 'booking/core']),
            new Definition('resources', __('Resources and Staff', 'daytidy'), self::render('resources'), ['module' => 'resources/core']),
            self::segment('presenters', __('Presenters', 'daytidy'), 'DayTidyPro\\Segments\\Offering\\Presenters', 'offering/presenter', '', true, [], true),
            self::segment('sponsors', __('Sponsors', 'daytidy'), 'DayTidyPro\\Segments\\Offering\\Sponsors', 'offering/sponsor', '', true, [], true),
            new Definition('booking-button', __('Booking Button', 'daytidy'), self::render('bookingButton'), [
                'module' => 'booking/core', 'targets' => ['root', 'button'], 'controls' => [
                    'label' => ['type' => 'string', 'default' => '', 'label' => __('Button label', 'daytidy')],
                    'formAnchor' => ['type' => 'string', 'default' => '', 'label' => __('Booking form anchor', 'daytidy'),
                        'help' => __('Use the form block’s HTML anchor on this page. Leave blank to link to the offering page.', 'daytidy')],
                ],
            ]),
            new Definition('saved-view', __('Saved DayTidy View', 'daytidy'), Closure::fromCallable([SavedView::class, 'renderWidget']), [
                'withOffering' => false, 'module' => 'views/core', 'controls' => [
                    'viewId' => ['type' => 'integer', 'default' => 0, 'control' => 'view', 'label' => __('Saved view', 'daytidy')],
                ],
            ]),
            new Definition('customer-portal', __('Customer Portal', 'daytidy'), Closure::fromCallable([Portal::class, 'renderWidget']), [
                'withOffering' => false, 'module' => 'booking/core',
            ]),
        ];

        $widgets = [];
        foreach ($catalog as $definition) $widgets[$definition->id] = $definition;
        foreach (apply_filters('DayTidy/F__DayTidy/Widgets/Registry__all/widgets', $widgets) as $definition)
        {
            if ($definition instanceof Definition && preg_match('/^[a-z][a-z0-9-]*$/D', $definition->id))
                $widgets[$definition->id] = $definition;
        }

        return $widgets;
    }

    public static function get(string $id): ?Definition
    {
        return self::all()[$id] ?? null;
    }

    public static function forSegment(string $class): ?Definition
    {
        foreach (self::all() as $definition)
            if ($definition->segment === $class) return $definition;

        return null;
    }

    /** @param array<string, array<string, mixed>> $controls */
    private static function segment(string $id, string $label, string $class, string $module, string $legacy = '',
        bool $heading = true, array $controls = [], bool $pro = false): Definition
    {
        return new Definition($id, $label, null, [
            'segment' => $class, 'module' => $module, 'legacyElement' => $legacy, 'legacyHeading' => $heading, 'controls' => $controls, 'pro' => $pro,
        ]);
    }

    private static function render(string $method): Closure
    {
        return Closure::fromCallable([Presentation::class, $method]);
    }

    /**
     * @param array<string|int, string> $options
     * @return array<string, mixed>
     */
    private static function choice(string $label, string $default, array $options): array
    {
        return ['type' => 'string', 'default' => $default, 'label' => $label,
            'enum' => array_map('strval', array_keys($options)), 'options' => (object) $options];
    }
}
