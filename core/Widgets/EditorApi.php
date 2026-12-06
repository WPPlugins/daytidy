<?php
namespace DayTidy\Widgets;

use DayTidy\Posts\Offering;
use DayTidy\Posts\View;
use WP_Error;
use WP_Query;
use WP_REST_Request;

final class EditorApi
{
    private const NAMESPACE = 'daytidy/v1';
    public const OFFERING_EDITOR = 'integrations/block_editor';

    public static function canUse(): bool
    {
        return current_user_can('edit_theme_options') || current_user_can('edit_pages') || current_user_can('edit_posts')
            || current_user_can(\DayTidy\Capabilities::MANAGE_OFFERINGS);
    }

    public static function initOfferingDiscovery(): void
    {
        // The existing opt-in supplies its own offering editor and revision guards.
        add_filter('DayTidy/F__DayTidy/Posts/Offering__args/args', static function (array $args): array
        {
            if (!empty($args['show_in_rest']) || \DayTidy\Modules::enabled(self::OFFERING_EDITOR)) return $args;

            $args['show_in_rest'] = true;
            $args['rest_controller_class'] = OfferingDiscovery::class;
            return $args;
        }, 9);
        add_filter('use_block_editor_for_post_type', static function (bool $enabled, string $type): bool
        {
            return $type === Offering::PT && self::readOnly() ? false : $enabled;
        }, 20, 2);
        add_filter('rest_endpoints', [self::class, 'restrictOfferingRoutes']);
        add_filter('rest_post_search_query', [self::class, 'protectOfferingSearch']);
        add_filter('posts_where', [self::class, 'protectOfferingSearchWhere'], 10, 2);
    }

    public static function readOnly(): bool
    {
        $type = get_post_type_object(Offering::PT);
        return $type && $type->rest_controller_class === OfferingDiscovery::class;
    }

    /**
     * @param array<string, mixed> $routes
     * @return array<string, mixed>
     */
    public static function restrictOfferingRoutes(array $routes): array
    {
        if (!self::readOnly()) return $routes;
        $type = get_post_type_object(Offering::PT);
        $path = '/' . ($type->rest_namespace ?: 'wp/v2') . '/' . ($type->rest_base ?: Offering::PT);
        foreach (array_keys($routes) as $route)
        {
            if (strpos($route, $path . '/') === 0 && (strpos($route, '/autosaves') !== false || strpos($route, '/revisions') !== false))
                unset($routes[$route]);
        }

        return $routes;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public static function protectOfferingSearch(array $args): array
    {
        if (!self::readOnly() || !in_array(Offering::PT, (array) ($args['post_type'] ?? []), true))
            return $args;
        if (self::canUse()) $args['daytidy_offering_discovery'] = true;
        else
        {
            $args['post_type'] = array_values(array_diff((array) $args['post_type'], [Offering::PT]));
            if (!$args['post_type']) $args['post__in'] = [0];
        }

        return $args;
    }

    public static function protectOfferingSearchWhere(string $where, WP_Query $query): string
    {
        if (!$query->get('daytidy_offering_discovery')) return $where;
        global $wpdb;

        return $where . $wpdb->prepare(" AND ({$wpdb->posts}.post_type <> %s OR {$wpdb->posts}.post_password = '')", Offering::PT);
    }

    public static function register(): void
    {
        register_rest_route(self::NAMESPACE, '/widget-choices', [
            'methods' => 'GET',
            'permission_callback' => [self::class, 'canUse'],
            'callback' => [self::class, 'choices'],
            'args' => [
                'kind' => ['type' => 'string', 'enum' => ['offering', 'view'], 'required' => true],
                'search' => ['type' => 'string', 'maxLength' => 100, 'default' => ''],
                'selected' => ['type' => 'integer', 'minimum' => 0, 'default' => 0],
            ],
        ]);
        register_rest_route(self::NAMESPACE, '/widget-preview', [
            'methods' => 'POST',
            'permission_callback' => [self::class, 'canUse'],
            'callback' => [self::class, 'preview'],
            'args' => [
                'widget' => ['type' => 'string', 'pattern' => '^[a-z][a-z0-9-]*$', 'required' => true],
                'attributes' => ['type' => 'object', 'default' => []],
                'postId' => ['type' => 'integer', 'minimum' => 0, 'default' => 0],
                'postType' => ['type' => 'string', 'default' => ''],
            ],
        ]);
    }

    /** @return list<array{value: int, label: string}> */
    public static function choices(WP_REST_Request $request): array
    {
        $type = $request['kind'] === 'view' ? View::PT : Offering::PT;
        $ids = get_posts([
            'post_type' => $type, 'post_status' => 'publish', 'has_password' => false,
            'fields' => 'ids', 'numberposts' => 20, 'orderby' => 'title ID', 'order' => 'ASC',
            's' => $request['search'],
        ]);
        if ($request['selected']) $ids[] = $request['selected'];
        $choices = [];
        foreach (array_unique($ids) as $id)
        {
            $post = RenderContext::publicPost((int) $id, $type);
            if (!$post) continue;
            $choices[] = ['value' => $post->ID, 'label' => $post->post_title ?: __('(No title)', 'daytidy')];
        }

        return $choices;
    }

    /** @return array{html: string}|WP_Error */
    public static function preview(WP_REST_Request $request)
    {
        $widget = Registry::get($request['widget']);
        if (!$widget) return new WP_Error('daytidy_widget_not_found', __('Widget not found.', 'daytidy'), ['status' => 404]);

        return ['html' => wp_kses_post(Blocks::render($widget, (array) $request['attributes'], [
            'postId' => $request['postId'], 'postType' => $request['postType'],
        ], true))];
    }
}
