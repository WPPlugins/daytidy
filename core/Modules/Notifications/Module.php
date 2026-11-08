<?php
namespace DayTidy\Modules\Notifications;

use DayTidy\Menu\Menus\Notifications;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Posts\Notification;

class Module extends Base implements ModuleInterface
{
    public string $parent = '';
    public string $key = 'notifications/core';
    public bool $default = true;

    public function name(): string
    {
        return esc_html__('Notifications', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Manage emails and future notification types.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'notifications',
            'name' => esc_html__('Notifications', 'daytidy'),
        ];
    }

    public function on(): void
    {
        (new Notification())->init();
        (new Seeder())->init();
        (new Dispatcher())->init();
        new Ajax\TestSend();

        add_filter('DayTidy/F__DayTidy/Menus__all/menus', function ($menus)
        {
            $menus[] = new Notifications();
            return $menus;
        });
    }
}
