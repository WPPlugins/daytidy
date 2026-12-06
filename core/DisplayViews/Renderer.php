<?php
namespace DayTidy\DisplayViews;

use DayTidy\Assets;

use DayTidy\DisplayViews\Types\AbstractView;
use DayTidy\DisplayViews\Types\FullCalendarView;
use DayTidy\DisplayViews\Types\GridView;
use DayTidy\DisplayViews\Types\ListView;
use InvalidArgumentException;

class Renderer
{
    /**
     * @param mixed[] $config
     */
    public function renderView(int $view_id, array $config, bool $public_only = false): string
    {
        Assets::enqueueFrontend([($config['type'] ?? '') === 'full_calendar' ? 'calendar' : 'views']);
        return $this->view($view_id, $config, $public_only)->render();
    }

    /**
     * @param mixed[] $config
     */
    public function view(int $view_id, array $config, bool $public_only = false): AbstractView
    {
        $config = Config::normalize($config);
        $type = (string) ($config['type'] ?? Config::DEFAULT_TYPE);
        $classes = $this->classes();
        $class = $classes[$type] ?? ListView::class;

        if (!is_string($class) || !class_exists($class) || !is_subclass_of($class, AbstractView::class))
        {
            throw new InvalidArgumentException('View class must extend ' . AbstractView::class . '.');
        }

        $view = new $class($view_id, $config);
        if ($public_only) $view->requirePublicOfferings();

        return $view;
    }

    /**
     * @return array<string, class-string<AbstractView>>
     */
    private function classes(): array
    {
        $classes = [
            'list' => ListView::class,
            'grid' => GridView::class,
            'full_calendar' => FullCalendarView::class,
        ];

        return (array) apply_filters('DayTidy/F__DayTidy/Views__classes/classes', $classes);
    }
}
