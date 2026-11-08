<?php
namespace DayTidy\DisplayViews;

use DayTidy\Bar;
use DayTidy\Interfaces\Shortcode as ShortcodeInterface;
use DayTidy\Posts\View;
use DayTidy\Shortcode as Base;

class Shortcode extends Base implements ShortcodeInterface
{
    public function __construct()
    {
        parent::__construct([
            'shortcode' => 'daytidy',
        ]);
    }

    public function output(array $atts = []): string
    {
        $atts = shortcode_atts([
            'id' => 0,
        ], $atts, 'daytidy');

        $view_id = absint($atts['id']);
        if ($view_id <= 0 || get_post_type($view_id) !== View::PT || get_post_status($view_id) !== 'publish') return '';

        Bar::instance()->add($view_id);

        return (new Renderer())->renderView($view_id, Config::get($view_id));
    }
}
