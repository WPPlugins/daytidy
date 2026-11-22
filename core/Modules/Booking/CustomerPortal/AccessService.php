<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Posts\Booking as BookingPost;
use WP_Post;

class AccessService
{
    private TokenService $tokens;
    private VerificationService $verification;

    public function __construct(?TokenService $tokens = null, ?VerificationService $verification = null)
    {
        $this->tokens = $tokens ?: new TokenService();
        $this->verification = $verification ?: new VerificationService($this->tokens);
    }

    public function canView(int $booking_id, string $token = ''): bool
    {
        if (!$this->bookingPost($booking_id)) return false;
        if ($this->isOwner($booking_id)) return true;

        return $this->tokens->matches($booking_id, $token);
    }

    public function canManage(int $booking_id, string $token = ''): bool
    {
        if (!$this->bookingPost($booking_id)) return false;
        if ($this->isOwner($booking_id)) return true;

        return $this->tokens->matches($booking_id, $token) && $this->verification->hasSession($booking_id);
    }

    public function isOwner(int $booking_id): bool
    {
        if (!is_user_logged_in()) return false;

        return $this->isOwnedByUser($booking_id, get_current_user_id());
    }

    public function isOwnedByUser(int $booking_id, int $user_id): bool
    {
        $post = $this->bookingPost($booking_id);
        if (!$post || $user_id <= 0) return false;

        if ((int) $post->post_author === $user_id) return true;
        if ((int) get_post_meta($booking_id, 'daytidy_customer_id', true) === $user_id) return true;

        return false;
    }

    public function bookingPost(int $booking_id): ?WP_Post
    {
        $post = $booking_id ? get_post($booking_id) : null;

        return $post instanceof WP_Post && $post->post_type === BookingPost::PT && $post->post_status === 'publish' ? $post : null;
    }
}
