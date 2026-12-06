<?php
namespace DayTidy\Widgets;

use WP_Error;
use WP_REST_Posts_Controller;
use WP_REST_Server;

final class OfferingDiscovery extends WP_REST_Posts_Controller
{
    public function register_routes(): void
    {
        register_rest_route($this->namespace, '/' . $this->rest_base, [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'get_items'],
                'permission_callback' => [$this, 'get_items_permissions_check'],
                'args' => $this->get_collection_params(),
            ],
            'schema' => [$this, 'get_public_item_schema'],
        ]);
        register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'get_item'],
                'permission_callback' => [$this, 'get_item_permissions_check'],
                'args' => ['context' => $this->get_context_param()],
            ],
            'schema' => [$this, 'get_public_item_schema'],
        ]);
    }

    public function get_items_permissions_check($request)
    {
        return EditorApi::canUse() ? true : $this->denied();
    }

    public function get_item_permissions_check($request)
    {
        if (!EditorApi::canUse()) return $this->denied();
        return RenderContext::publicPost((int) $request['id'])
            ? true : new WP_Error('rest_post_invalid_id', __('Offering not found.', 'daytidy'), ['status' => 404]);
    }

    /**
     * @param array<string, mixed> $prepared_args
     * @param \WP_REST_Request|null $request
     * @return array<string, mixed>
     */
    protected function prepare_items_query($prepared_args = [], $request = null)
    {
        $prepared_args = parent::prepare_items_query($prepared_args, $request);
        $prepared_args['post_status'] = 'publish';
        $prepared_args['has_password'] = false;
        return $prepared_args;
    }

    private function denied(): WP_Error
    {
        return new WP_Error('rest_forbidden', __('You cannot access offering discovery.', 'daytidy'),
            ['status' => rest_authorization_required_code()]);
    }

    public function prepare_item_for_response($item, $request)
    {
        $post = RenderContext::publicPost((int) $item->ID);
        if (!$post) return rest_ensure_response([]);

        $description = wpautop(esc_html(wp_strip_all_tags(strip_shortcodes($post->post_content))));
        $data = [
            'id' => $post->ID, 'type' => $post->post_type, 'slug' => $post->post_name,
            'title' => ['rendered' => esc_html($post->post_title), 'raw' => $post->post_title],
            'link' => get_permalink($post),
            'status' => 'publish',
            'content' => ['rendered' => $description, 'raw' => $description, 'protected' => false],
            'excerpt' => ['rendered' => esc_html($post->post_excerpt), 'protected' => false],
            'featured_media' => get_post_thumbnail_id($post),
        ];

        $fields = $this->get_fields_for_response($request);
        $data = array_intersect_key($data, array_fill_keys(array_map(static function (string $field): string
        {
            return explode('.', $field, 2)[0];
        }, $fields), true));
        return rest_ensure_response($this->filter_response_by_context($data, $request['context'] ?? 'view'));
    }
}
