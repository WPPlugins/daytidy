<?php
namespace DayTidy\Widgets;

use DayTidy\Assets;
use DayTidy\Kses;
use DayTidy\Plugin\Profile;
use DayTidy\Posts\Offering;
use DayTidy\SingleOffering\Context as LegacyContext;
use WP_Block;
use WP_Block_Type;

final class Blocks
{
    private const SCRIPT = 'daytidy-widget-editor';
    private const CSS = 'daytidy-widgets';

    public static function supported(): bool
    {
        return version_compare($GLOBALS['wp_version'] ?? '0', '6.3', '>=')
            && function_exists('register_block_type') && function_exists('get_block_wrapper_attributes');
    }

    public function init(): void
    {
        if (!self::supported()) return;

        add_action('init', [$this, 'register'], 20);
        add_action('enqueue_block_assets', [$this, 'editorStyle']);
        add_action('rest_api_init', [EditorApi::class, 'register']);
        EditorApi::initOfferingDiscovery();
    }

    public function register(): void
    {
        $version = (new Assets())->version();
        wp_register_script(self::SCRIPT, Assets::url('dist/js/widget-editor.min.js'), [
            'wp-api-fetch', 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n',
        ], $version, true);
        wp_register_style(self::CSS, Assets::url('dist/css/widgets.css'), [], $version);

        $editor = [];
        foreach (Registry::all() as $widget)
        {
            $schema = $widget->schema();
            $attributes = $widget->blockAttributes();
            $editor[] = $schema + ['blockAttributes' => (object) $attributes];
            $block_type = new WP_Block_Type($widget->blockName(), [
                'title' => $widget->label,
                'category' => 'daytidy',
                'attributes' => $attributes,
                'supports' => $widget->supports,
                'uses_context' => $widget->withOffering ? ['postId', 'postType'] : [],
                'editor_script_handles' => [self::SCRIPT],
                'render_callback' => static function (array $attributes, string $content, WP_Block $block) use ($widget): string
                {
                    $preview = RenderContext::isPreview();
                    // Core substitutes defaults for invalid serialized attributes before rendering.
                    $raw = $block->parsed_block['attrs'] ?? [];
                    if ($widget->withOffering && array_key_exists('offeringId', $raw))
                        $attributes['offeringId'] = $raw['offeringId'];
                    $markup = self::render($widget, $attributes, $block->context, $preview);
                    if ($markup === '') return '';

                    if (!$preview) wp_enqueue_style(self::CSS);
                    $wrapper = ['class' => 'daytidy-widget'];
                    if (!empty($widget->supports['anchor']) && is_string($attributes['anchor'] ?? null))
                    {
                        $anchor = Presentation::anchor($attributes['anchor']);
                        if ($anchor !== '') $wrapper['id'] = $anchor;
                    }

                    return '<div ' . get_block_wrapper_attributes($wrapper) . '>' . $markup . '</div>';
                },
            ]);
            $block_type->api_version = 3;
            register_block_type($block_type);
        }

        $json = wp_json_encode($editor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS);
        if ($json !== false) wp_add_inline_script(self::SCRIPT, 'window.daytidyWidgets = ' . $json . ';', 'before');
        wp_set_script_translations(self::SCRIPT, 'daytidy', Profile::getInstance()->path() . '/i18n/languages');

        add_filter('block_categories_all', static function (array $categories): array
        {
            $categories[] = ['slug' => 'daytidy', 'title' => __('DayTidy', 'daytidy')];
            return $categories;
        });
        $this->patterns();
    }

    public function editorStyle(): void
    {
        if (!is_admin()) return;

        wp_enqueue_style(self::CSS);
        $booking = Registry::get('booking-form');
        if (!$booking || !$booking->available()) return;

        Assets::tokens();
        $version = (new Assets())->version();
        wp_enqueue_style('daytidy-widget-preview-booking', Assets::url('dist/css/frontend-booking.css'), ['daytidy-tokens'], $version);
        wp_enqueue_style('daytidy-widget-preview-offering', Assets::url('dist/css/frontend-single-offering.css'), ['daytidy-tokens'], $version);
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $blockContext
     */
    public static function render(Definition $widget, array $attributes, array $blockContext, bool $preview): string
    {
        $context = $widget->withOffering
            ? RenderContext::native($attributes, $blockContext, $preview)
            : new RenderContext(null, $preview, true);
        if (!$widget->available())
            return $preview ? Presentation::placeholder(__('This widget requires an active DayTidy module.', 'daytidy')) : '';
        if ($widget->withOffering && !$context->offering)
            return $preview ? Presentation::placeholder(__('No published offering is available for this block.', 'daytidy')) : '';

        $previous = LegacyContext::current();
        LegacyContext::set(null);
        try { $markup = trim($widget->render($context, $widget->normalize($attributes))); }
        finally { LegacyContext::set($previous); }

        if ($markup === '')
            return $preview ? Presentation::placeholder(__('There is nothing to display for this block yet.', 'daytidy')) : '';

        if (!$preview && $widget->segment !== '' && $widget->id !== 'booking-form')
            Assets::enqueueFrontend(['single-offering']);

        return $preview ? $markup : Kses::page($markup);
    }

    private function patterns(): void
    {
        register_block_pattern_category('daytidy', ['label' => __('DayTidy', 'daytidy')]);

        $layouts = [
            'appointment' => [__('Appointment or Service', 'daytidy'), ['description', 'price', 'duration', 'resources']],
            'event' => [__('Event', 'daytidy'), ['schedule', 'locations', 'description', 'agenda', 'pricing-options']],
            'class' => [__('Class', 'daytidy'), ['description', 'hosts', 'upcoming-sessions', 'pricing-options']],
        ];

        foreach ($layouts as $id => [$title, $details])
        {
            $content = <<<'BLOCKS'
<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group">
<!-- wp:daytidy/title /--><!-- wp:daytidy/featured-image /-->
<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">
BLOCKS;
            foreach ($details as $detail) $content .= '<!-- wp:daytidy/' . $detail . ' /-->';
            $content .= <<<'BLOCKS'
</div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column">
<!-- wp:daytidy/booking-form /--></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->
BLOCKS;

            register_block_pattern('daytidy/' . $id, [
                'title' => $title,
                'categories' => ['daytidy'],
                'postTypes' => ['wp_template', Offering::PT, 'page'],
                'content' => str_replace("\n", '', $content),
            ]);
        }
    }
}
