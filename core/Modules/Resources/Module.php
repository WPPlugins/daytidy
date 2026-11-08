<?php
namespace DayTidy\Modules\Resources;

use DayTidy\Menu\Menus\Resources as ResourcesMenu;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'resources/core';
    public bool $default = true;
    public bool $featured = true;

    public function name(): string
    {
        return esc_html__('Resources', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Manage reusable staff, rooms, equipment, and other constrained assets for scheduled offerings.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'offering',
            'name' => esc_html__('Offering', 'daytidy'),
        ];
    }

    public function on(): void
    {
        add_filter('DayTidy/F__DayTidy/Menus__all/menus', function ($menus)
        {
            $menus[] = new ResourcesMenu();

            return $menus;
        });
    }
}
