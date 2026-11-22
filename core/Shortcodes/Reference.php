<?php
namespace DayTidy\Shortcodes;

class Reference
{
    /**
     * @return array<int, array<string, string>>
     */
    public static function offering(int $offering_id = 0): array
    {
        $id = $offering_id > 0 ? (string) $offering_id : 'OFFERING_ID';
        $entries = [
            [
                'tag' => 'daytidy-booking',
                'label' => __('Booking (default layout)', 'daytidy'),
                'description' => __('Display the booking flow with the offering title, description, image, and card layout. This is the default when layout is omitted.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-booking',
                'label' => __('Booking form only', 'daytidy'),
                'description' => __('Use layout="form" to embed the booking flow without the offering title, description, image, or surrounding card. Booking step instructions, fields, and controls remain visible.', 'daytidy'),
                'layout' => 'form',
            ],
            [
                'tag' => 'daytidy-booking',
                'label' => __('Booking form without step introductions', 'daytidy'),
                'description' => __('Set intro="0" to hide booking step headings and introductory text. Use intro="1" to show them (the default). This option works with either layout and both booking shortcode names.', 'daytidy'),
                'layout' => 'form',
                'intro' => '0',
            ],
            [
                'tag' => 'daytidy-booking',
                'label' => __('Booking with numbered horizontal progress', 'daytidy'),
                'description' => __('Set progress="horizontal-2" to show large step numbers, completion checkmarks, and a separate underline for each booking step. Both booking shortcode names and layouts support this option.', 'daytidy'),
                'layout' => 'form',
                'progress' => 'horizontal-2',
            ],
            [
                'tag' => 'daytidy-booking',
                'label' => __('Booking with vertical progress', 'daytidy'),
                'description' => __('Set progress="vertical-1" to show booking steps beside the form in wide containers. It switches to horizontal progress in containers 800px wide or smaller. Use progress="horizontal-1" for the original horizontal layout or omit progress to use the offering or global setting. Both booking shortcode names and layouts support this option.', 'daytidy'),
                'layout' => 'form',
                'progress' => 'vertical-1',
            ],
            [
                'tag' => 'daytidy-seg-schedule',
                'label' => __('Schedule', 'daytidy'),
                'description' => __('Display the offering schedule, including its dates and times.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-sessions',
                'label' => __('Sessions', 'daytidy'),
                'description' => __('List upcoming sessions for this offering.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-cost',
                'label' => __('Cost', 'daytidy'),
                'description' => __('Display the offering prices.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-locations',
                'label' => __('Locations', 'daytidy'),
                'description' => __('Display the locations assigned to this offering.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-hosts',
                'label' => __('Hosts', 'daytidy'),
                'description' => __('Display the hosts assigned to this offering.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-agenda',
                'label' => __('Agenda', 'daytidy'),
                'description' => __('Display the agenda configured for this offering.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-offering-data',
                'label' => __('Offering Data', 'daytidy'),
                'description' => __('Display completed custom offering fields.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-infolink',
                'label' => __('Information link', 'daytidy'),
                'description' => __('Display the information link configured for this offering.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-presenters',
                'label' => __('Presenters (Pro)', 'daytidy'),
                'description' => __('Display the presenters assigned to this offering. Requires the Pro Presenters module.', 'daytidy'),
            ],
            [
                'tag' => 'daytidy-seg-sponsors',
                'label' => __('Sponsors (Pro)', 'daytidy'),
                'description' => __('Display the sponsors assigned to this offering. Requires the Pro Sponsors module.', 'daytidy'),
            ],
        ];

        foreach ($entries as &$entry)
        {
            $entry['shortcode'] = '[' . $entry['tag'] . ' id="' . $id . '"'
                . (isset($entry['layout']) ? ' layout="' . $entry['layout'] . '"' : '')
                . (isset($entry['intro']) ? ' intro="' . $entry['intro'] . '"' : '')
                . (isset($entry['progress']) ? ' progress="' . $entry['progress'] . '"' : '') . ']';
        }

        unset($entry);

        return self::registered($entries);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function pages(): array
    {
        return self::registered([
            [
                'tag' => 'daytidy',
                'label' => __('Saved view', 'daytidy'),
                'description' => __('Display a saved list, grid, or calendar view. Replace VIEW_ID with the saved view ID, not an offering ID. Copy its ready-to-use shortcode from the View editor.', 'daytidy'),
                'shortcode' => '[daytidy id="VIEW_ID"]',
            ],
            [
                'tag' => 'daytidy-customer-portal',
                'label' => __('Customer portal', 'daytidy'),
                'description' => __('Display customer booking access. Add this shortcode to a published page and select that page under DayTidy > Settings > Booking. No ID is required.', 'daytidy'),
                'shortcode' => '[daytidy-customer-portal]',
            ],
            [
                'tag' => 'daytidy-dashboard',
                'label' => __('Frontend dashboard (Pro)', 'daytidy'),
                'description' => __('Display the Pro frontend management dashboard on a page for authorized users. Requires the Pro Frontend Dashboard module. No ID is required.', 'daytidy'),
                'shortcode' => '[daytidy-dashboard]',
            ],
        ]);
    }

    /**
     * @param array<int, array<string, string>> $entries
     * @return array<int, array<string, string>>
     */
    private static function registered(array $entries): array
    {
        return array_values(array_filter($entries, static function(array $entry): bool
        {
            return shortcode_exists($entry['tag']);
        }));
    }
}
