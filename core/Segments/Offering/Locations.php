<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Segments\Offering as OfferingSegment;
use DayTidy\Interfaces\Segment as SegmentInterface;

class Locations extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-locations';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        $locations = $this->offering()->getLocations();
        if (!count($locations)) return '';

        return $this->render('segments.offering.locations', [
            'locations' => $locations,
            'offering' => $this->offering(),
        ]);
    }
}
