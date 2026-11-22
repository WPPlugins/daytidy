<?php
namespace DayTidy\Modules\Notifications\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Entities\Booking;
use DayTidy\Entities\Notification as NotificationEntity;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Notifications\Defaults;
use DayTidy\Modules\Notifications\DeliveryLog;
use DayTidy\Modules\Notifications\EmailSender;
use DayTidy\Modules\Notifications\GuestVerificationEmail;
use DayTidy\Modules\Notifications\Registry;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Posts\Notification as NotificationPost;

class TestSend extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-test-notification',
            'request_key' => 'daytidy',
            'capability' => Capabilities::MANAGE_SETTINGS,
            'nonce_action' => 'daytidy-test-notification',
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $notification_id = absint($data['notification_id'] ?? 0);
        $booking_id = absint($data['booking_id'] ?? 0);
        $context = sanitize_key((string) ($data['context'] ?? ''));
        $email = sanitize_email((string) ($data['email'] ?? ''));

        $notification = new NotificationEntity($notification_id);
        $trigger = $notification->trigger();
        $booking = $booking_id && $trigger !== Registry::TRIGGER_GUEST_BOOKING_VERIFICATION_CODE ? new Booking($booking_id) : null;
        $template = $this->template($data, $notification, $context);
        $placeholders = $this->placeholders($notification);
        if (Registry::isGuestVerification($trigger))
        {
            $template = GuestVerificationEmail::completeTemplate($trigger, $template);
            if (!$booking && $trigger === Registry::TRIGGER_GUEST_CANCELLATION_VERIFICATION_CODE)
                $placeholders['booking_ref'] = 'sample-booking';
        }

        $results = (new EmailSender())->send(
            $notification,
            $booking,
            $context,
            [
                'force' => true,
                'test_to' => [$email],
                'suppress_extra_recipients' => true,
                'template' => $template,
                'placeholders' => $placeholders,
                'source' => DeliveryLog::SOURCE_TEST,
            ]
        );

        if (!empty($results['sent']))
        {
            return AjaxResult::success(esc_html__('Test email sent.', 'daytidy'), $results);
        }

        $message = !empty($results['messages'])
            ? implode('<br>', array_map('esc_html', (array) $results['messages']))
            : esc_html__('Test email could not be sent.', 'daytidy');

        return AjaxResult::failure($message, $results);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $errors = [];

        $notification_id = absint($data['notification_id'] ?? 0);
        $notification = $notification_id ? get_post($notification_id) : null;
        if (!$notification || $notification->post_type !== NotificationPost::PT)
        {
            $errors[] = esc_html__('Notification is invalid.', 'daytidy');
        }

        $trigger = $notification_id ? (new NotificationEntity($notification_id))->trigger() : '';
        $booking_id = absint($data['booking_id'] ?? 0);
        $booking = $booking_id ? get_post($booking_id) : null;
        if (($booking_id || !Registry::isGuestVerification($trigger)) && (!$booking || $booking->post_type !== BookingPost::PT))
        {
            $errors[] = esc_html__('Booking is invalid.', 'daytidy');
        }

        $email = sanitize_email((string) ($data['email'] ?? ''));
        if (!is_email($email))
        {
            $errors[] = esc_html__('Test email address is invalid.', 'daytidy');
        }

        $context = sanitize_key((string) ($data['context'] ?? ''));
        if (!array_key_exists($context, Registry::contexts($trigger)))
        {
            $errors[] = esc_html__('Recipient is invalid for this trigger.', 'daytidy');
        }

        return AjaxValidationResult::fromState(!count($errors), $errors);
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    private function template(array $data, NotificationEntity $notification, string $context): array
    {
        $templates = isset($data['templates']) && is_array($data['templates']) ? $data['templates'] : [];
        $template = isset($templates[$context]) && is_array($templates[$context])
            ? $templates[$context]
            : $notification->template($context);

        $template = array_replace_recursive(Defaults::blankTemplate($notification->trigger(), $context), $template);

        return [
            'active' => 1,
            'subject' => sanitize_text_field((string) ($template['subject'] ?? '')),
            'content' => wp_kses_post((string) ($template['content'] ?? '')),
            'to' => $this->picker((array) ($template['to'] ?? [])),
            'cc_enabled' => !empty($template['cc_enabled']) ? 1 : 0,
            'cc' => $this->picker((array) ($template['cc'] ?? [])),
            'bcc_enabled' => !empty($template['bcc_enabled']) ? 1 : 0,
            'bcc' => $this->picker((array) ($template['bcc'] ?? [])),
            'attach_ical' => !empty($template['attach_ical']) ? 1 : 0,
            'attachments' => $this->attachments((array) ($template['attachments'] ?? [])),
            'collections' => $this->collections((array) ($template['collections'] ?? [])),
        ];
    }

    /**
     * @return string[]
     */
    private function placeholders(NotificationEntity $notification): array
    {
        if (Registry::isGuestVerification($notification->trigger())) return ['guest_verification_code' => '123456'];
        if ($notification->trigger() !== Registry::TRIGGER_CUSTOMER_PORTAL_VERIFICATION_CODE) return [];

        return [
            'booking_verification_code' => '123456',
            'booking_verification_code_expiry_minutes' => '15',
        ];
    }

    /**
     * @param mixed[] $picker
     * @return mixed[]
     */
    private function picker(array $picker): array
    {
        return [
            'users' => isset($picker['users']) && is_array($picker['users'])
                ? array_values(array_filter(array_map('absint', $picker['users'])))
                : [],
            'roles' => isset($picker['roles']) && is_array($picker['roles'])
                ? array_values(array_filter(array_map('sanitize_key', $picker['roles'])))
                : [],
            'emails' => isset($picker['emails']) ? sanitize_textarea_field((string) $picker['emails']) : '',
        ];
    }

    /**
     * @param mixed[] $attachments
     * @return int[]
     */
    private function attachments(array $attachments): array
    {
        return array_values(array_filter(array_map('absint', $attachments)));
    }

    /**
     * @param mixed[] $collections
     * @return string[]
     */
    private function collections(array $collections): array
    {
        $sanitized = [];
        foreach (Registry::collectionKeys() as $key)
        {
            $sanitized[$key] = wp_kses_post((string) ($collections[$key] ?? ''));
        }

        return $sanitized;
    }
}
