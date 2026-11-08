<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;
use DayTidy\Posts\View;

class Views extends Base
{
    public function __construct()
    {
        parent::__construct([
            'parent' => 'daytidy',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_OFFERINGS,
            'slug' => 'edit.php?post_type=' . View::PT,
            'callback' => [],
            'position' => 4,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Views', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Views', 'daytidy');
    }
}
