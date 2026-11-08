<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Segments\Offering as OfferingSegment;
use DayTidy\Interfaces\Segment as SegmentInterface;

class Sessions extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-sessions';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        // Offering
        $offering = $this->offering();

        // Sessions
        $sessions = $offering->getUpcomingSessions();
        if (!count($sessions)) return '';

        return $this->render('segments.offering.sessions', [
            'sessions' => $sessions,
            'offering' => $offering,
        ]);
    }
}
