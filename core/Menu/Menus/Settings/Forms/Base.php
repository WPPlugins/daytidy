<?php
namespace DayTidy\Menu\Menus\Settings\Forms;

use Webilia\WP\Interfaces\Initiable;

class Base implements Initiable
{
    public function init(): void
    {
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__accordions/accordions', [$this, 'accordions'], 10, 2);
    }
}
