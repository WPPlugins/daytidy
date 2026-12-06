<?php

namespace DayTidy\Modules\Integrations\BlockEditor;

use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;
use DayTidy\Assets;
use DayTidy\Posts\Offering;
use WP_Error;
use WP_Post;
use WP_REST_Request;

final class OfferingRevision
{
    /** @var array<int, int> */
    private array $snapshots = [];

    public function init(): void
    {
        add_action('enqueue_block_editor_assets', [$this, 'enqueue']);
        add_filter('rest_request_before_callbacks', [$this, 'guard'], 10, 3);
        add_filter('rest_request_after_callbacks', [$this, 'snapshot'], 10, 3);
    }

    public function enqueue(): void
    {
        $post = get_post();
        if (!$post instanceof WP_Post || $post->post_type !== Offering::PT) return;
        $route = self::route() . '/' . $post->ID;
        $handle = 'daytidy-block-editor-revision';
        wp_enqueue_script($handle, Assets::url('dist/js/backend-block-editor-revision.min.js'),
            ['wp-api-fetch', 'wp-data', 'wp-editor'], (new Assets())->version(), true);
        wp_localize_script($handle, 'daytidyBlockEditorRevision', [
            'id' => $post->ID, 'route' => $route, 'restUrl' => rest_url($route),
            'metaboxUrl' => admin_url('post.php'), 'field' => EditorRevision::FIELD, 'header' => EditorRevision::HEADER,
        ]);
    }

    /**
     * @param mixed $response
     * @param array<mixed> $handler
     * @return mixed
     */
    public function guard($response, array $handler, WP_REST_Request $request)
    {
        if ($response !== null) return $response;
        $pattern = '#^' . preg_quote(self::route(), '#') . '/([1-9][0-9]*)(/autosaves)?/?$#D';
        if (!preg_match($pattern, $request->get_route(), $match)) return $response;

        $method = $request->get_method();
        $snapshot = $method === 'GET' && empty($match[2]) && $request->get_param('context') === 'edit';
        if (!$snapshot && !in_array($method, ['POST', 'PUT', 'PATCH'], true)) return $response;
        $id = (int) $match[1];
        // WordPress runs this filter before the endpoint's own permission callback.
        if (get_post_type($id) !== Offering::PT || !current_user_can('edit_post', $id)) return $response;

        try
        {
            $lock = new WriteLock();
            if ($snapshot)
            {
                $lock->holdForRequest();
                wp_cache_delete($id, 'posts');
                wp_cache_delete($id, 'post_meta');
                $this->snapshots[spl_object_id($request)] = $id;
                return $response;
            }

            $lock->holdOfferingForRequest($id, static function () use ($id, $request): void
            {
                wp_cache_delete($id, 'posts');
                wp_cache_delete($id, 'post_meta');
                if (!EditorRevision::matches($request->get_header(EditorRevision::HEADER), EditorRevision::blockOffering($id)))
                    throw new ServiceError('stale_revision');
            });
        }
        catch (ServiceError $error)
        {
            if ($error->reason() === 'stale_revision')
                return new WP_Error('daytidy_stale_configuration_revision',
                    __('The offering changed while you were editing. Reload the editor and review the current values before saving.', 'daytidy'),
                    ['status' => 409]);

            return new WP_Error('daytidy_configuration_unavailable',
                __('The offering configuration could not be checked. Please try again.', 'daytidy'), ['status' => 503]);
        }

        return $response;
    }

    /**
     * @param mixed $response
     * @param array<mixed> $handler
     * @return mixed
     */
    public function snapshot($response, array $handler, WP_REST_Request $request)
    {
        $key = spl_object_id($request);
        $id = $this->snapshots[$key] ?? null;
        unset($this->snapshots[$key]);
        if ($id === null || is_wp_error($response)) return $response;
        $result = rest_ensure_response($response);
        $data = $result->get_data();
        if ($result->get_status() !== 200 || !is_array($data) || (int) ($data['id'] ?? 0) !== $id) return $response;

        try { $data[EditorRevision::FIELD] = EditorRevision::blockOffering($id); }
        catch (ServiceError $error)
        {
            return new WP_Error('daytidy_configuration_unavailable',
                __('The offering configuration could not be checked. Please try again.', 'daytidy'), ['status' => 503]);
        }

        $result->set_data($data);
        $result->header('Cache-Control', 'private, no-store');
        return $result;
    }

    private static function route(): string
    {
        $type = get_post_type_object(Offering::PT);
        return '/' . (($type->rest_namespace ?? '') ?: 'wp/v2') . '/' . (($type->rest_base ?? '') ?: Offering::PT);
    }
}
