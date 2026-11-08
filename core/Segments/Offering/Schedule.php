<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\Segments\Offering as OfferingSegment;
use Exception;

class Schedule extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-schedule';

    public function init(): void
    {
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        $offering = $this->offering();

        try
        {
            $session = $offering->sessions()->active();

            return $this->render('segments.offering.schedule', compact('session', 'offering'));
        }
        catch (Exception $e)
        {
            return '';
        }
    }
}
