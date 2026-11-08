<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Posts\Booking as BookingPost;

class Repository
{
    /**
     * @return int[]
     */
    public function currentUserBookingIds(): array
    {
        if (!is_user_logged_in()) return [];

        $user_id = get_current_user_id();
        $ids = [];

        $ids = array_merge($ids, $this->queryIds([
            'author' => $user_id,
        ]));

        $meta_query = [
            'relation' => 'OR',
            [
                'key' => 'daytidy_customer_id',
                'value' => (string) $user_id,
            ],
        ];

        $ids = array_merge($ids, $this->queryIds([
            'meta_query' => $meta_query,
        ]));

        return array_values(array_unique(array_map('absint', $ids)));
    }

    /**
     * @param mixed[] $args
     * @return int[]
     */
    private function queryIds(array $args): array
    {
        $args = array_merge([
            'post_type' => BookingPost::PT,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'orderby' => 'date',
            'order' => 'DESC',
            'no_found_rows' => true,
        ], $args);

        $posts = get_posts($args);
        $ids = [];

        foreach ($posts as $post)
        {
            if (is_numeric($post))
            {
                $ids[] = (int) $post;
                continue;
            }

            if ($post instanceof \WP_Post) $ids[] = (int) $post->ID;
        }

        return $ids;
    }
}
