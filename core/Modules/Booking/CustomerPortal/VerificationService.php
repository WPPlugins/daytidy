<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Entities\Notification as NotificationEntity;
use DayTidy\Modules\Notifications\EmailSender;
use DayTidy\Modules\Notifications\Registry;
use DayTidy\Modules\Notifications\Renderer;
use DayTidy\Posts\Notification as NotificationPost;

class VerificationService
{
    const COOKIE = 'daytidy_customer_portal_session';

    private TokenService $tokens;

    public function __construct(?TokenService $tokens = null)
    {
        $this->tokens = $tokens ?: new TokenService();
    }

    public function sendCode(int $booking_id, string $token): bool
    {
        $booking_id = absint($booking_id);
        $token = $this->tokens->sanitizeToken($token);
        if (!$booking_id || !$this->tokens->matches($booking_id, $token)) return false;
        if ($this->rateLimited($booking_id)) return false;

        $email = sanitize_email((string) get_post_meta($booking_id, 'daytidy_email', true));
        if (!is_email($email)) return false;

        $code = (string) wp_rand(100000, 999999);
        set_transient($this->codeKey($booking_id, $token), [
            'hash' => wp_hash_password($code),
            'attempts' => 0,
        ], PortalSettings::CODE_TTL);

        $this->incrementRateLimit($booking_id);

        $sent = $this->sendNotification($booking_id, $email, $code);

        return $sent !== null ? $sent : $this->sendFallbackEmail($email, $code);
    }

    private function sendNotification(int $booking_id, string $email, string $code): ?bool
    {
        $notification_ids = $this->notificationIds();
        if (!count($notification_ids)) return null;

        $context = Registry::CONTEXT_PRIMARY_BOOKER;
        $custom = [];
        $required = null;
        foreach ($notification_ids as $notification_id)
        {
            $notification = new NotificationEntity($notification_id);
            if (!$notification->enabled() || $notification->type() !== Registry::TYPE_EMAIL
                || empty($notification->template($context)['active'])) continue;

            if ($notification->requiredRecipient() !== null) $required = $required ?? $notification;
            else $custom[] = $notification;
        }

        // A custom portal template takes precedence over the required default.
        $notifications = $custom ?: ($required ? [$required] : []);
        if (!$notifications) return null;

        $booking = new BookingEntity($booking_id);
        $sender = new EmailSender();
        $sent = false;
        $placeholders = [
            'booking_verification_code' => esc_html($code),
            'booking_verification_code_expiry_minutes' => (string) (PortalSettings::CODE_TTL / MINUTE_IN_SECONDS),
        ];

        foreach ($notifications as $notification)
        {
            $results = $sender->send($notification, $booking, $context, [
                'test_to' => [$email],
                'suppress_extra_recipients' => true,
                'placeholders' => $placeholders,
            ]);

            $sent = $sent || !empty($results['sent']);
        }

        return $sent;
    }

    private function sendFallbackEmail(string $email, string $code): bool
    {
        $subject = sprintf(
            // translators: Placeholder values.
            esc_html__('[%s] Your booking verification code', 'daytidy'),
            esc_html(get_bloginfo('name'))
        );
        $message = sprintf(
            /* translators: %s: verification code. */
            esc_html__('Your DayTidy verification code is %s. It expires in 15 minutes.', 'daytidy'),
            $code
        );

        return (bool) wp_mail($email, Renderer::plainText($subject), Renderer::plainText($message));
    }

    /**
     * @return int[]
     */
    private function notificationIds(): array
    {
        if (!post_type_exists(NotificationPost::PT)) return [];

        $ids = get_posts([
            'post_type' => NotificationPost::PT,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => [
                [
                    'key' => 'daytidy_notification_trigger',
                    'value' => Registry::TRIGGER_CUSTOMER_PORTAL_VERIFICATION_CODE,
                ],
                [
                    'key' => 'daytidy_notification_type',
                    'value' => Registry::TYPE_EMAIL,
                ],
            ],
        ]);

        $ids = array_values(array_filter(array_map('absint', $ids)));

        $ids = (array) apply_filters(
            'DayTidy/F__DayTidy/Modules/Booking/CustomerPortal/VerificationService__notification_ids/ids',
            $ids
        );

        return array_values(array_filter(array_map('absint', $ids)));
    }

    public function verifyCode(int $booking_id, string $token, string $code): bool
    {
        $booking_id = absint($booking_id);
        $token = $this->tokens->sanitizeToken($token);
        $code = preg_replace('/\D+/', '', $code);
        if (!$booking_id || !$this->tokens->matches($booking_id, $token) || strlen((string) $code) !== 6) return false;

        $key = $this->codeKey($booking_id, $token);
        $data = get_transient($key);
        if (!is_array($data) || empty($data['hash'])) return false;

        $attempts = absint($data['attempts'] ?? 0);
        if ($attempts >= 5)
        {
            delete_transient($key);
            return false;
        }

        if (!wp_check_password((string) $code, (string) $data['hash']))
        {
            $data['attempts'] = $attempts + 1;
            set_transient($key, $data, PortalSettings::CODE_TTL);

            return false;
        }

        delete_transient($key);
        $this->createSession($booking_id);

        return true;
    }

    public function hasSession(int $booking_id): bool
    {
        $session_id = isset($_COOKIE[self::COOKIE]) ? sanitize_text_field(wp_unslash((string) $_COOKIE[self::COOKIE])) : '';
        if ($session_id === '') return false;

        $data = get_transient($this->sessionKey($session_id));

        return is_array($data) && absint($data['booking_id'] ?? 0) === absint($booking_id);
    }

    private function createSession(int $booking_id): void
    {
        $session_id = wp_generate_password(40, false, false);
        set_transient($this->sessionKey($session_id), [
            'booking_id' => absint($booking_id),
        ], PortalSettings::SESSION_TTL);

        $args = [
            'expires' => time() + PortalSettings::SESSION_TTL,
            'path' => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
            'domain' => defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '',
            'secure' => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];

        setcookie(self::COOKIE, $session_id, $args);
        $_COOKIE[self::COOKIE] = $session_id;
    }

    private function codeKey(int $booking_id, string $token): string
    {
        return 'daytidy_portal_code_' . absint($booking_id) . '_' . md5($token);
    }

    private function sessionKey(string $session_id): string
    {
        return 'daytidy_portal_session_' . md5($session_id);
    }

    private function rateLimited(int $booking_id): bool
    {
        return absint(get_transient($this->rateKey($booking_id))) >= 5;
    }

    private function incrementRateLimit(int $booking_id): void
    {
        $key = $this->rateKey($booking_id);
        set_transient($key, absint(get_transient($key)) + 1, HOUR_IN_SECONDS);
    }

    private function rateKey(int $booking_id): string
    {
        $ip = sanitize_text_field(wp_unslash((string) ($_SERVER['REMOTE_ADDR'] ?? '')));

        return 'daytidy_portal_code_rate_' . absint($booking_id) . '_' . md5($ip);
    }
}
