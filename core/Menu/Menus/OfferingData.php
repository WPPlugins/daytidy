<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Config;
use DayTidy\Forms\Builder;
use DayTidy\Menu\Base;

class OfferingData extends Base
{
    const PAGE = 'daytidy-offering-data';

    public function __construct()
    {
        parent::__construct([
            'parent' => '',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_SETTINGS,
            'slug' => self::PAGE,
            'callback' => [$this, 'output'],
            'position' => 3.5,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Custom Fields', 'daytidy');
    }

    public function title(): string
    {
        return $this->label();
    }

    public function output(): void
    {
        $config = Config::module('offering/core');
        $form = (new Builder())->display([
            'name' => 'daytidy[fields]',
            'id' => 'daytidy-offering-data-fields',
            'fields' => isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : [],
        ]);

        $this->print('menus.offerings.data', compact('form'));
    }
}
