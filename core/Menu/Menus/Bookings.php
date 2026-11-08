<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;
use DayTidy\Posts\Booking;

class Bookings extends Base
{
    public function __construct()
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_BOOKINGS,
            'slug' => 'edit.php?post_type='.Booking::PT,
            'callback' => [],
            'position' => 5,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Bookings', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Bookings', 'daytidy');
    }
}
