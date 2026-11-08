<?php
namespace DayTidy\SingleOffering;

use DayTidy\Assets;

use DayTidy\Bar;
use DayTidy\Capabilities;
use DayTidy\Kses;
use DayTidy\Posts\Offering;
use DayTidy\SingleOffering\Styles\StyleInterface;
use WP_Post;

class Renderer
{
    public function init(): void
    {
        add_filter('the_content', [$this, 'filterContent'], 20);
        add_filter('template_include', [$this, 'template'], 99);
    }

    public function template(string $template): string
    {
        if (is_admin() || !is_singular(Offering::PT)) return $template;

        $offering_id = (int) get_queried_object_id();
        if ($offering_id <= 0 || !(new PageResolver())->isGenerated($offering_id)) return $template;

        // Block themes render their header, footer, and post content through the template canvas.
        if (function_exists('wp_is_block_theme') && wp_is_block_theme()) return $template;

        return dirname(__DIR__, 2) . '/views/single-offering/page.php';
    }

    public function filterContent(string $content): string
    {
        if (!$this->shouldRender()) return $content;

        remove_filter('the_content', [$this, 'filterContent'], 20);

        try
        {
            $post = get_post();
            $raw_content = $post instanceof WP_Post ? (string) get_post_field('post_content', $post->ID) : $content;
            if ($post instanceof WP_Post && current_user_can(Capabilities::MANAGE_SETTINGS))
            {
                Bar::instance()->menu(
                    admin_url('admin.php?page=daytidy-settings&tab=single-offering'),
                    esc_html__('Single Offering Settings', 'daytidy'),
                    'single-offering-settings'
                );
            }

            $output = $post instanceof WP_Post ? $this->render($post->ID, $raw_content) : $content;
        }
        finally
        {
            add_filter('the_content', [$this, 'filterContent'], 20);
        }

        return Kses::page($output);
    }

    public function render(int $offering_id, string $content = ''): string
    {
        Assets::enqueueFrontend(['single-offering']);
        $config = Config::forOffering($offering_id);
        $styles = Registry::styles();
        $style_key = (string) ($config['style'] ?? Registry::DEFAULT_STYLE);

        if (!Registry::hasStyle($style_key))
        {
            $style_key = Registry::DEFAULT_STYLE;
        }

        $class = (string) ($styles[$style_key]['class'] ?? '');
        if (!class_exists($class)) return $content;

        $style = new $class();
        if (!$style instanceof StyleInterface) return $content;

        $context = new Context($offering_id, $config, $content);
        Context::set($context);

        try
        {
            $output = $style->render($context);
        }
        finally
        {
            Context::set(null);
        }

        return apply_filters(
            'DayTidy/F__DayTidy/SingleOffering/Renderer__render/output',
            $output,
            $context,
            $style,
            $this
        );
    }

    private function shouldRender(): bool
    {
        if (is_admin() || !is_singular(Offering::PT) || !is_main_query() || !in_the_loop()) return false;

        $post = get_post();

        return $post instanceof WP_Post
            && $post->post_type === Offering::PT
            && $post->ID === (int) get_queried_object_id()
            && !post_password_required($post)
            && (new PageResolver())->isGenerated($post->ID);
    }
}
