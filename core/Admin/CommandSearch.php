<?php
namespace DayTidy\Admin;

use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Posts\Booking;
use DayTidy\Posts\Coupon;
use DayTidy\Posts\Notification;
use DayTidy\Posts\Offering;
use DayTidy\Posts\View;
use DayTidy\Taxonomies\Offering\Category;
use DayTidy\Taxonomies\Offering\Host;
use DayTidy\Taxonomies\Offering\Label;
use DayTidy\Taxonomies\Offering\Location;
use DayTidy\Taxonomies\Offering\Tag;
use WP_Error;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;

final class CommandSearch
{
    public const REST_NAMESPACE = 'daytidy/v1';
    public const REST_ROUTE = '/command-search';

    private const RESULT_LIMIT = 10;
    private const QUERY_LIMIT = 50;
    private const POST_TYPES = [Offering::PT, View::PT, Booking::PT, Coupon::PT, Notification::PT];
    private const TAXONOMIES = [
        Category::TAX, Tag::TAX, Label::TAX, Location::TAX, Host::TAX,
        'daytidy-offering-presenter', 'daytidy-offering-sponsor',
    ];

    public function init(): void
    {
        add_action('rest_api_init', [$this, 'register']);
    }

    public function register(): void
    {
        if (!function_exists('wp_enqueue_command_palette_assets')) return;

        register_rest_route(self::REST_NAMESPACE, self::REST_ROUTE, [
            'methods' => 'GET',
            'permission_callback' => [$this, 'permission'],
            'callback' => [$this, 'search'],
            'args' => [
                'search' => [
                    'type' => 'string',
                    'required' => true,
                    'maxLength' => 200,
                    'validate_callback' => 'rest_validate_request_arg',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);
    }

    /** @return true|WP_Error */
    public function permission(WP_REST_Request $request)
    {
        $user_id = get_current_user_id();
        if (!$user_id || wp_validate_auth_cookie('', 'logged_in') !== $user_id)
        {
            return new WP_Error('rest_not_logged_in', __('A WordPress login is required.', 'daytidy'), ['status' => 401]);
        }

        $nonce = $request->get_header('X-WP-Nonce');
        if (!$nonce || !wp_verify_nonce($nonce, 'wp_rest'))
        {
            return new WP_Error('rest_cookie_invalid_nonce', __('The WordPress session could not be verified.', 'daytidy'), ['status' => 403]);
        }

        return true;
    }

    public function search(WP_REST_Request $request): WP_REST_Response
    {
        $search = trim((string) $request->get_param('search'));
        $items = [];
        if ($search !== '')
        {
            $posts = $this->posts($search);
            $terms = $this->terms($search);
            while (count($items) < self::RESULT_LIMIT && ($posts || $terms))
            {
                if ($posts) $items[] = array_shift($posts);
                if ($terms && count($items) < self::RESULT_LIMIT) $items[] = array_shift($terms);
            }
        }

        return new WP_REST_Response(['items' => $items], 200, ['Cache-Control' => 'private, no-store']);
    }

    /** @return array<int, array{kind: string, id: int, title: string, type_label: string, url: string}> */
    private function posts(string $search): array
    {
        $statuses = array_diff(get_post_stati(['internal' => false, 'show_in_admin_all_list' => true]),
            ['trash', 'auto-draft', 'inherit', Booking::PENDING_REGISTRATION]);
        $types = [];
        $groups = ['all' => [], 'own' => []];
        foreach (self::POST_TYPES as $name)
        {
            $type = get_post_type_object($name);
            if (!$type || !$type->show_ui || !current_user_can($type->cap->edit_posts)) continue;

            $editable = $statuses;
            if ($type->map_meta_cap && !current_user_can($type->cap->edit_published_posts))
            {
                $editable = array_diff($editable, ['publish', 'future']);
            }

            $types[$name] = $type;
            if (!current_user_can($type->cap->edit_others_posts))
            {
                if ($editable) $groups['own'][implode(',', $editable)][] = $name;
                continue;
            }

            // A user can edit their own private posts even without edit_private_posts.
            if ($type->map_meta_cap && in_array('private', $editable, true) && !current_user_can($type->cap->edit_private_posts))
            {
                $groups['own']['private'][] = $name;
                $editable = array_diff($editable, ['private']);
            }

            if ($editable) $groups['all'][implode(',', $editable)][] = $name;
        }

        $title_queries = [];
        $reference_queries = [];
        foreach ($groups as $scope => $status_groups)
        {
            foreach ($status_groups as $status_list => $names)
            {
                $args = [
                    'post_type' => $names,
                    'post_status' => explode(',', $status_list),
                    'posts_per_page' => self::QUERY_LIMIT,
                    'no_found_rows' => true,
                    'ignore_sticky_posts' => true,
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                ];
                if ($scope === 'own') $args['author'] = get_current_user_id();

                $title_queries[] = $args + ['s' => $search, 'search_columns' => ['post_title']];
                if (in_array(Booking::PT, $names, true))
                {
                    $reference_queries[] = [
                        'post_type' => Booking::PT,
                        'meta_key' => BookingEntity::REF_META_KEY,
                        'meta_value' => $search,
                        'meta_compare' => 'LIKE',
                    ] + $args;
                }
            }
        }

        $items = [];
        foreach (array_merge($reference_queries, $title_queries) as $args)
        {
            $query = new WP_Query($args);
            foreach ($query->posts as $post)
            {
                $id = (int) $post->ID;
                if (isset($items[$id]) || !isset($types[$post->post_type]) || !current_user_can('edit_post', $id)) continue;
                $url = get_edit_post_link($id, 'raw');
                if (!$url) continue;

                $booking = $post->post_type === Booking::PT;
                $title = wp_strip_all_tags($post->post_title);
                $items[$id] = [
                    'kind' => $booking ? 'booking' : 'post',
                    'id' => $id,
                    'title' => $booking ? $this->bookingTitle($id, $title) : $title,
                    'type_label' => $types[$post->post_type]->labels->singular_name,
                    'url' => $url,
                ];

                if (count($items) >= self::RESULT_LIMIT) return array_values($items);
            }
        }

        return array_values($items);
    }

    private function bookingTitle(int $id, string $title): string
    {
        if ($title === '')
        {
            // translators: %d is the WordPress booking post ID.
            $title = sprintf(__('Booking #%d', 'daytidy'), $id);
        }

        $reference = wp_strip_all_tags((string) get_post_meta($id, BookingEntity::REF_META_KEY, true));
        if ($reference === '') return $title;

        // translators: 1: Booking title, 2: Booking reference.
        return sprintf(__('%1$s (%2$s)', 'daytidy'), $title, $reference);
    }

    /** @return array<int, array{kind: string, id: int, title: string, type_label: string, url: string}> */
    private function terms(string $search): array
    {
        $taxonomies = [];
        foreach (self::TAXONOMIES as $name)
        {
            $taxonomy = get_taxonomy($name);
            if ($taxonomy && $taxonomy->show_ui && current_user_can($taxonomy->cap->edit_terms))
            {
                $taxonomies[$name] = $taxonomy;
            }
        }

        if (!$taxonomies) return [];

        $terms = get_terms([
            'taxonomy' => array_keys($taxonomies),
            'name__like' => $search,
            'hide_empty' => false,
            'number' => self::QUERY_LIMIT,
            'update_term_meta_cache' => false,
        ]);
        if (is_wp_error($terms)) return [];

        $items = [];
        foreach ($terms as $term)
        {
            if (!isset($taxonomies[$term->taxonomy]) || !current_user_can('edit_term', $term->term_id)) continue;
            $url = get_edit_term_link($term);
            if (!$url || is_wp_error($url)) continue;

            $items[] = [
                'kind' => 'term',
                'id' => (int) $term->term_id,
                'title' => wp_strip_all_tags($term->name),
                'type_label' => $taxonomies[$term->taxonomy]->labels->singular_name,
                'url' => $url,
            ];
            if (count($items) >= self::RESULT_LIMIT) break;
        }

        return $items;
    }
}
