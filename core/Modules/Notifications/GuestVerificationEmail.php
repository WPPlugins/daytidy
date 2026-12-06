<?php
namespace DayTidy\Modules\Notifications;

use DayTidy\Entities\Booking;
use DayTidy\Entities\Notification;
use DayTidy\Posts\Notification as NotificationPost;

final class GuestVerificationEmail
{
    public static function send(string $trigger, string $email, string $code, ?Booking $booking = null): bool
    {
        $context = Registry::CONTEXT_PRIMARY_BOOKER;
        $placeholders = ['guest_verification_code' => esc_html($code)];
        if (post_type_exists(NotificationPost::PT))
        {
            $ids = get_posts([
                'post_type' => NotificationPost::PT,
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'orderby' => 'ID',
                'order' => 'DESC',
                'meta_query' => [
                    ['key' => 'daytidy_notification_trigger', 'value' => $trigger],
                    ['key' => 'daytidy_notification_type', 'value' => Registry::TYPE_EMAIL],
                ],
            ]);

            $selected = null;
            foreach ($ids as $id)
            {
                $notification = new Notification((int) $id);
                $template = $notification->template($context);
                if (!$notification->enabled() || empty($template['active'])) continue;

                if ($notification->requiredRecipient() === null)
                {
                    $selected = $notification;
                    break;
                }

                $selected = $selected ?? $notification;
            }

            if ($selected)
            {
                $result = (new EmailSender())->send($selected, $booking, $context, [
                    'test_to' => [$email],
                    'template' => self::completeTemplate($trigger, $selected->template($context)),
                    'placeholders' => $placeholders,
                ]);
                return !empty($result['sent']);
            }
        }

        // Verification also works when the notification module is off or a template is unavailable.
        $template = Defaults::template($trigger, $context);
        $renderer = new Renderer();
        $recipient = ['email' => $email, 'context' => $context];
        $subject = Renderer::plainText($renderer->render($template, $booking, $recipient, 'subject', $placeholders));
        $body = $renderer->render($template, $booking, $recipient, 'content', $placeholders);
        return (bool) wp_mail($email, $subject, $body, ['Content-Type: text/html; charset=UTF-8']);
    }

    /**
     * @param mixed[] $template
     * @return mixed[]
     */
    public static function completeTemplate(string $trigger, array $template): array
    {
        $context = Registry::CONTEXT_PRIMARY_BOOKER;
        if (trim((string) ($template['subject'] ?? '')) === '')
            $template['subject'] = Defaults::subject($trigger, $context);

        $content = (string) ($template['content'] ?? '');
        if (strpos($content, '{guest_verification_code}') === false)
            $template['content'] = $content . Defaults::content($trigger, $context);

        return $template;
    }
}
