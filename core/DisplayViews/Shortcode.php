<?php
namespace DayTidy\DisplayViews;

use DayTidy\Bar;
use DayTidy\Interfaces\Shortcode as ShortcodeInterface;
use DayTidy\Posts\View;
use DayTidy\Shortcode as Base;
use DayTidy\Widgets\Presentation;
use DayTidy\Widgets\RenderContext;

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

        $id = absint($atts['id']);
        if (RenderContext::isPreview()) return self::renderWidget(new RenderContext(null, true), ['viewId' => $id]);

        return self::display($id);
    }

    /** @param array<string, mixed> $attributes */
    public static function renderWidget(RenderContext $context, array $attributes): string
    {
        $id = $attributes['viewId'];
        $post = RenderContext::publicPost($id, View::PT);
        if (!$post) return '';
        if ($context->preview)
        {
            // translators: %s is the name of the saved view.
            return Presentation::placeholder(sprintf(__('Saved view: %s', 'daytidy'), $post->post_title));
        }

        return self::display($id, true);
    }

    private static function display(int $view_id, bool $public_only = false): string
    {
        if ($view_id <= 0 || get_post_type($view_id) !== View::PT || get_post_status($view_id) !== 'publish') return '';

        Bar::instance()->add($view_id);

        return (new Renderer())->renderView($view_id, Config::get($view_id), $public_only);
    }
}
