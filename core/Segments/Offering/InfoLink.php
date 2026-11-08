<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Segments\Offering as OfferingSegment;
use DayTidy\Interfaces\Segment as SegmentInterface;
use Webilia\WP\Helpers\Str;

class InfoLink extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-infolink';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        $link = $this->offering()->getInfoLink();
        $title = $this->offering()->getInfoTitle();
        $target = $this->offering()->getInfoTarget();

        // No Sufficient Data
        if (Str::empty($link) or Str::empty($title)) return '';

        return $this->render('segments.offering.infolink', [
            'link' => $link,
            'title' => $title,
            'target' => $target,
            'offering' => $this->offering(),
        ]);
    }
}
