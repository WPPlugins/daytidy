<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;

class Documentation extends Base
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
            'slug' => 'https://docs.webilia.com/daytidy/',
            'callback' => [],
            'position' => 30,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Documentation', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Documentation', 'daytidy');
    }
}
