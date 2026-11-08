<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Segments\Offering as OfferingSegment;
use DayTidy\Interfaces\Segment as SegmentInterface;

class Hosts extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-hosts';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        $hosts = $this->offering()->getHosts();
        if (!count($hosts)) return '';

        return $this->render('segments.offering.hosts', [
            'hosts' => $hosts,
            'offering' => $this->offering(),
        ]);
    }
}
