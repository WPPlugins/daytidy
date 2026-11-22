<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Capabilities;
use DayTidy\Posts\Offering;
use WP_Post;

final class OfferingDetails
{
    private const CONTENT_BYTES = 16384;
    private const HTML = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'blockquote' => [], 'code' => [], 'pre' => [],
        'a' => ['href' => true, 'title' => true],
    ];

    /**
     * @param mixed $value
     */
    public static function content($value): string
    {
        if (!is_string($value) || strlen($value) > self::CONTENT_BYTES || wp_check_invalid_utf8($value) !== $value)
            Input::invalid('offering.content');
        // WordPress runs shortcodes and block rendering when displaying the offering.
        $sanitized = wp_kses($value, self::HTML, ['http', 'https', 'mailto']);
        if (preg_match('/\[\s*\/?[^\s\[\]<>\/=]+|<!--\s*\/?wp:/i', $value . "\n" . $sanitized))
            Input::invalid('offering.content');
        return $sanitized;
    }

    public static function contentView(string $content): ?string
    {
        if (strlen($content) > self::CONTENT_BYTES) return null;
        return str_replace('[', '&#91;', wp_kses(
            preg_replace('/<!--.*?-->/s', '', $content), self::HTML, ['http', 'https', 'mailto']
        ));
    }

    public static function image(int $id): WP_Post
    {
        $post = get_post($id);
        if (!$post || $post->post_type !== 'attachment' || $post->post_status !== 'inherit'
            || strpos($post->post_mime_type, 'image/') !== 0 || !current_user_can('read_post', $id)
            || ((int) $post->post_author !== get_current_user_id() && !current_user_can('edit_post', $id)))
            throw new ServiceError(ServiceError::NOT_FOUND);
        if ($post->post_parent)
        {
            $parent = get_post($post->post_parent);
            if (!$parent || !current_user_can('read_post', $parent->ID)
                || ($parent->post_type === Offering::PT && get_post_status($parent) !== 'publish'
                    && !Capabilities::canManageOffering($parent->ID)))
                throw new ServiceError(ServiceError::NOT_FOUND);
        }

        $file = get_attached_file($id);
        if (self::offloaded($id))
        {
            $metadata = wp_get_attachment_metadata($id, true);
            if (empty($metadata['width']) || empty($metadata['height']))
                throw new ServiceError(ServiceError::NOT_FOUND);
        }
        else
        {
            $root = realpath(wp_get_upload_dir()['basedir']);
            $local = $file && !wp_is_stream($file) ? realpath($file) : false;
            if (!$local || !$root || strpos($local, trailingslashit($root)) !== 0 || !is_file($local)
                || wp_get_image_mime($local) !== $post->post_mime_type)
                throw new ServiceError(ServiceError::NOT_FOUND);
        }

        return $post;
    }

    /** A registered storage integration supplies the canonical remote file or URL. */
    public static function offloaded(int $id): bool
    {
        $file = get_attached_file($id);
        if ($file && wp_is_stream($file)) return true;
        if (!has_filter('wp_get_attachment_url')) return false;

        $url = wp_get_attachment_url($id);
        $uploads = wp_get_upload_dir();
        $remote = $url ? wp_parse_url($url) : false;
        $local = wp_parse_url($uploads['baseurl']);
        if (!is_array($remote) || !is_array($local) || empty($remote['host'])
            || !in_array($remote['scheme'] ?? '', ['http', 'https'], true))
            return false;

        return $remote['host'] !== ($local['host'] ?? '')
            || strpos($remote['path'] ?? '', trailingslashit($local['path'] ?? '/')) !== 0;
    }

    /**
     * @return array<mixed>
     */
    public static function thumbnail(int $id): array
    {
        if (!$id) return ['state' => 'unset', 'attachment' => null];
        try { self::image($id); }
        catch (ServiceError $error) { return ['state' => 'unavailable', 'attachment' => null]; }

        return ['state' => 'available', 'attachment' => Input::siteReference($id)];
    }

    /**
     * @param mixed $value
     */
    public static function intentImage($value): int
    {
        if ($value === null) return 0;
        $id = Input::referenceId($value, 'offering.featured_image');
        self::image($id);
        return $id;
    }

    public static function setThumbnail(int $offering, int $image, Transaction $transaction): void
    {
        if ($image)
        {
            global $wpdb;
            $locked = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID=%d FOR UPDATE", $image));
            if (!$locked || $wpdb->last_error) throw new ServiceError('stale_revision');
            wp_cache_delete($image, 'posts');
            wp_cache_delete($image, 'post_meta');
            self::image($image);
            set_post_thumbnail($offering, $image);
        }
        else delete_post_thumbnail($offering);
        $transaction->assertBoundary();
        $transaction->check();
        if ((int) get_post_meta($offering, '_thumbnail_id', true) !== $image)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }
}
