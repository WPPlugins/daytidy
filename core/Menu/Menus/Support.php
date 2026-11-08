<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;

class Support extends Base
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::ACCESS_ADMIN,
            'slug' => 'https://webilia.com',
            'callback' => [],
            'position' => 31,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Support', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Support', 'daytidy');
    }
}
