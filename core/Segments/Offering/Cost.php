<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Render\Price;
use DayTidy\Segments\Offering as OfferingSegment;
use DayTidy\Interfaces\Segment as SegmentInterface;
use Webilia\WP\Helpers\Str;

class Cost extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-cost';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        $cost = $this->offering()->getCost();
        $currency = $this->offering()->getCurrency();
        $currency_position = $this->offering()->getCurrencyPosition();

        // No Sufficient Data
        if (Str::empty($cost) || Str::empty($currency)) return '';

        $price = new Price((float) $cost, $currency, $currency_position);

        return $this->render('segments.offering.cost', [
            'price' => $price,
            'offering' => $this->offering(),
        ]);
    }
}
