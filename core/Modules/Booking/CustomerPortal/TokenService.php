<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Db;
use DayTidy\Posts\Booking as BookingPost;
use WP_Post;

class TokenService
{
    const META_TOKEN_HASH = 'daytidy_customer_portal_token_hash';

    public function token(int $booking_id): string
    {
        $booking_id = absint($booking_id);
        if (!$this->bookingPost($booking_id)) return '';

        $token = hash_hmac('sha256', $this->payload($booking_id), wp_salt('auth'));
        $this->ensureHash($booking_id, $token);

        return $token;
    }

    public function bookingId(string $token): int
    {
        $token = $this->sanitizeToken($token);
        if ($token === '') return 0;

        $db = new Db();
        $booking_id = $db->getVar($db->prepare(
            "SELECT `post_id`
            FROM `#__postmeta`
            WHERE `meta_key` = %s
            AND `meta_value` = %s
            LIMIT 1",
            self::META_TOKEN_HASH,
            $this->hash($token)
        ));

        $booking_id = absint($booking_id);
        if (!$this->bookingPost($booking_id)) return 0;

        return $booking_id;
    }

    public function matches(int $booking_id, string $token): bool
    {
        $booking_id = absint($booking_id);
        $token = $this->sanitizeToken($token);
        if (!$booking_id || $token === '') return false;

        return hash_equals($this->hash($token), (string) get_post_meta($booking_id, self::META_TOKEN_HASH, true));
    }

    public function sanitizeToken(string $token): string
    {
        $token = strtolower(trim($token));

        return preg_match('/^[a-f0-9]{64}$/', $token) ? $token : '';
    }

    private function ensureHash(int $booking_id, string $token): void
    {
        $hash = $this->hash($token);
        if ((string) get_post_meta($booking_id, self::META_TOKEN_HASH, true) === $hash) return;

        update_post_meta($booking_id, self::META_TOKEN_HASH, $hash);
    }

    private function hash(string $token): string
    {
        return hash_hmac('sha256', $token, wp_salt('secure_auth'));
    }

    private function payload(int $booking_id): string
    {
        $ref = (string) get_post_meta($booking_id, 'daytidy_ref', true);

        return implode('|', [
            'daytidy-customer-portal',
            (string) $booking_id,
            $ref,
            home_url('/'),
        ]);
    }

    private function bookingPost(int $booking_id): ?WP_Post
    {
        $post = $booking_id ? get_post($booking_id) : null;

        return $post instanceof WP_Post && $post->post_type === BookingPost::PT ? $post : null;
    }
}
