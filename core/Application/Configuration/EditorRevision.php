<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Data\ResourceScopes;
use DayTidy\Db;
use DayTidy\Resources\Repository;
use WP_Post;

final class EditorRevision
{
    public const FIELD = 'daytidy_configuration_revision';
    public const HEADER = 'X-Daytidy-Configuration-Revision';
    private const AGENT_REVISION_META = 'daytidy_configuration_agent_revision';
    private const BOOKING_REVISION_META = 'daytidy_configuration_booking_revision';

    public static function offering(int $id, bool $classicEditor = false): string
    {
        $db = new Db();
        $post = $db->getRow($db->prepare('SELECT post_title,post_status,post_author FROM `#__posts` WHERE ID=%d', $id), ARRAY_A);
        self::check($db);
        if ($classicEditor && $post)
        {
            // WordPress autosaves the title and promotes an auto-draft to a draft
            // while the same form is open. Delegated writes also advance their marker.
            unset($post['post_title']);
            if ($post['post_status'] === 'auto-draft') $post['post_status'] = 'draft';
        }

        $meta = $db->getResults($db->prepare(
            'SELECT meta_key,meta_value FROM `#__postmeta` WHERE post_id=%d AND meta_key LIKE %s AND meta_key<>%s ORDER BY meta_id',
            $id, $db->escLike('daytidy_') . '%', self::BOOKING_REVISION_META
        ), ARRAY_A);
        self::check($db);

        $children = [];
        if (ResourceScopes::enabled(ResourceScopes::OFFERING))
        {
            $repository = new Repository($db);
            foreach ($repository->resources(['scope' => ResourceScopes::OFFERING, 'offering_id' => $id, 'limit' => 0]) as $resource)
                $children[] = self::resource($resource->id());
            self::check($db);
        }

        return self::sign(['offering', $id, $post, $meta, $children]);
    }

    public static function catalogPost(int $id): string
    {
        $db = new Db();
        $post = $db->getRow($db->prepare(
            'SELECT post_type,post_title,post_status,post_name,post_author FROM #__posts WHERE ID=%d', $id
        ), ARRAY_A);
        self::check($db);
        $meta = $db->getResults($db->prepare(
            'SELECT meta_key,meta_value FROM #__postmeta WHERE post_id=%d AND meta_key LIKE %s ORDER BY meta_id',
            $id, $db->escLike('daytidy_') . '%'
        ), ARRAY_A);
        self::check($db);
        return self::sign(['catalog-post', $id, $post, $meta]);
    }

    public static function catalogTerm(int $id, string $taxonomy): string
    {
        $db = new Db();
        $term = $db->getRow($db->prepare(
            'SELECT t.name,t.slug,tt.description,tt.parent FROM #__terms t
             INNER JOIN #__term_taxonomy tt ON tt.term_id=t.term_id
             WHERE t.term_id=%d AND tt.taxonomy=%s', $id, $taxonomy
        ), ARRAY_A);
        self::check($db);
        $meta = $db->getResults($db->prepare(
            'SELECT meta_key,meta_value FROM #__termmeta WHERE term_id=%d AND meta_key LIKE %s ORDER BY meta_id',
            $id, $db->escLike('daytidy_') . '%'
        ), ARRAY_A);
        self::check($db);
        return self::sign(['catalog-term', $id, $taxonomy, $term, $meta]);
    }

    public static function bookingMarker(int $id): string
    {
        return get_post_meta($id, self::AGENT_REVISION_META, true) . ':' . get_post_meta($id, self::BOOKING_REVISION_META, true);
    }

    public static function blockOffering(int $id): string
    {
        $db = new Db();
        $marker = $db->getVar($db->prepare(
            'SELECT meta_value FROM `#__postmeta` WHERE post_id=%d AND meta_key=%s ORDER BY meta_id LIMIT 1',
            $id, self::AGENT_REVISION_META
        ));
        self::check($db);
        return self::sign(['block-offering', $id, (string) $marker]);
    }

    public static function quickOffering(WP_Post $post): string
    {
        return self::sign(['quick-offering', $post->ID, $post->post_title, $post->post_status, $post->post_author,
            $post->post_modified_gmt, self::blockOffering($post->ID)]);
    }

    public static function advanceOffering(int $id): void
    {
        self::advance($id, self::AGENT_REVISION_META);
    }

    /** Block-editor REST and metabox writes share one editor revision. */
    public static function advanceBookingMarker(int $id): void
    {
        self::advance($id, self::BOOKING_REVISION_META);
    }

    private static function advance(int $id, string $key): void
    {
        $revision = bin2hex(random_bytes(32));
        if (!update_post_meta($id, $key, $revision) || get_post_meta($id, $key, true) !== $revision)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    public static function resource(int $id): string
    {
        $db = new Db();
        $repository = new Repository($db);
        $resource = $repository->resource($id);
        self::check($db);
        $hours = $repository->configurationRows('availability', $id);
        self::check($db);
        $exceptions = $repository->configurationRows('exceptions', $id);
        self::check($db);
        return self::sign(['resource', $id, $resource ? $resource->toArray() : null, $hours, $exceptions]);
    }

    /** @param mixed $value */
    public static function matches($value, string $current): bool
    {
        return is_string($value) && hash_equals($current, $value);
    }

    /** @param array<mixed> $state */
    private static function sign(array $state): string
    {
        return hash_hmac('sha256', serialize([(int) get_current_blog_id(), get_current_user_id(), $state]), wp_salt('nonce'));
    }

    private static function check(Db $db): void
    {
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }
}
