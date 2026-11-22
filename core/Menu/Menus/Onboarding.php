<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;

class Onboarding extends Base
{
    const PAGE = 'daytidy-onboarding';

    public function __construct()
    {
        parent::__construct([
            'parent' => '',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_SETTINGS,
            'slug' => self::PAGE,
            'callback' => [$this, 'output'],
            'position' => 29,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Offering Wizard', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Offering Wizard', 'daytidy');
    }
}
