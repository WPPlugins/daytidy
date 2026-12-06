<?php
namespace DayTidy\Modules\DisplayViews;

use DayTidy\Menu\Menus\Views as ViewsMenu;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Posts\View;
use DayTidy\DisplayViews\Ajax\CalendarSessions;
use DayTidy\DisplayViews\Ajax\Items;
use DayTidy\DisplayViews\OfferingDataIndexer;
use DayTidy\DisplayViews\Shortcode;

class Module extends Base implements ModuleInterface
{
    public string $key = 'views/core';
    public bool $default = true;
    public bool $featured = true;

    public function name(): string
    {
        return esc_html__('Views', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Create reusable offering list, grid, and calendar displays with filters and pagination.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'display',
            'name' => esc_html__('Display', 'daytidy'),
        ];
    }

    public function on(): void
    {
        (new View())->init();
        (new Shortcode())->init();

        new Items();
        new CalendarSessions();
        new Items(true);
        new CalendarSessions(true);

        (new OfferingDataIndexer())->init();

        add_filter('DayTidy/F__DayTidy/Menus__all/menus', function ($menus)
        {
            $menus[] = new ViewsMenu();
            return $menus;
        });
    }
}
