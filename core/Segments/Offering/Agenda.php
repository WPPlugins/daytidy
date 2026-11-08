<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\Segments\Offering as OfferingSegment;
use Webilia\WP\Helpers\Arr;

class Agenda extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-agenda';

    public function init(): void
    {
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        $agenda = $this->offering()->getAgenda();
        $offering = $this->offering();

        if (Arr::empty($agenda)) return '';

        return $this->render('segments.offering.agenda', compact('agenda', 'offering'));
    }
}
