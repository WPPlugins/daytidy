<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;
use DayTidy\Posts\Offering;

class Offerings extends Base
{
    public function __construct()
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_OFFERINGS,
            'slug' => 'edit.php?post_type=' . Offering::PT,
            'callback' => [],
            'position' => 3,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Offerings', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Offerings', 'daytidy');
    }
}
