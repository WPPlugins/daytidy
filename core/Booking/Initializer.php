<?php
namespace DayTidy\Booking;

use DayTidy\Booking\Ajax as AjaxHandler;
use DayTidy\Modules\Booking\Coupons\Handlers\ApplyCoupon;
use DayTidy\Segments\Offering\Booking as BookingSegment;
use Webilia\WP\Interfaces\Initiable;

class Initializer implements Initiable
{
    public function init(): void
    {
        // Booking Segment
        (new BookingSegment())->init();

        // Booking Ajax Handler
        new AjaxHandler();
        new ApplyCoupon();
    }
}
