<?php
namespace DayTidy\Modules\Notifications;

use DayTidy\Booking\StateService;
use DayTidy\Data\BookingStatus;
use DayTidy\Db;
use DayTidy\Entities\Booking;
use DayTidy\Entities\Notification;
use DayTidy\Posts\Notification as NotificationPost;
use DayTidy\Posts\Booking as BookingPost;

class ReminderScheduler
{
    private Db $db;
    private ReminderJobRepository $jobs;
    private EmailSender $sender;

    public function __construct(?Db $db = null, ?ReminderJobRepository $jobs = null, ?EmailSender $sender = null)
    {
        $this->db = $db ?: new Db();
        $this->jobs = $jobs ?: new ReminderJobRepository($this->db);
        $this->sender = $sender ?: new EmailSender();
    }

    public function init(): void
    {
        add_action('DayTidy/A__DayTidy/Booking/Booking__add/added', [$this, 'scheduleForBooking'], 20, 2);
        add_action('DayTidy/A__DayTidy/Booking/StateService__transition/after', [$this, 'scheduleAfterStateChange'], 20, 5);
        add_action('DayTidy/A__DayTidy/Booking/Booking__reschedule/after', [$this, 'scheduleAfterReschedule'], 20, 3);
        add_action('DayTidy/A__DayTidy/Posts/Notification__store/data', [$this, 'backfillStoredNotification'], 20, 1);
        add_action(ReminderJob::CRON_HOOK, [$this, 'processJob'], 10, 1);
        add_action(ReminderJob::SWEEPER_HOOK, [$this, 'sweep']);
    }

    /**
     * @param mixed[] $context
     */
    public function scheduleAfterStateChange(int $booking_id, string $dimension, string $current, string $status, array $context): void
    {
        if ($dimension !== StateService::DIMENSION_BOOKING) return;

        $this->scheduleForBooking($booking_id, $context);
    }

    /**
     * @param mixed[] $context
     * @param mixed[] $history
     */
    public function scheduleAfterReschedule(int $booking_id, array $context, array $history): void
    {
        $context['schedule_reminders'] = true;
        $context['refresh_sent_reminders'] = true;

        $this->scheduleForBooking($booking_id, $context);
    }

    /**
     * @param mixed[] $context
     */
    public function scheduleForBooking(int $booking_id, array $context = []): void
    {
        if (array_key_exists('schedule_reminders', $context))
        {
            if (!$context['schedule_reminders']) return;
        }
        else if (array_key_exists('send_notifications', $context) && !$context['send_notifications']) return;
        if ($this->terminal($booking_id)) return;

        $session = $this->firstFutureSession($booking_id);
        if ($session === '') return;

        foreach ($this->notificationIds() as $notification_id)
        {
            $this->scheduleNotificationForBooking($notification_id, $booking_id, $session, !empty($context['refresh_sent_reminders']));
        }
    }

    /**
     * @param object $notification
     */
    public function backfillStoredNotification($notification): void
    {
        $notification_id = is_object($notification) && method_exists($notification, 'id')
            ? absint($notification->id())
            : 0;
        if (!$notification_id) return;

        $this->backfillNotification($notification_id);
    }

    public function backfillNotification(int $notification_id): void
    {
        if (!$this->isEligibleNotification($notification_id)) return;

        foreach ($this->futureBookingIds() as $booking_id)
        {
            $this->scheduleNotificationForBooking($notification_id, $booking_id);
        }
    }

    public function processJob(int $job_id): void
    {
        $job = $this->jobs->find($job_id);
        if (!$job) return;

        $status = (string) ($job->status ?? '');
        if (!in_array($status, [ReminderJob::STATUS_PENDING, ReminderJob::STATUS_FAILED], true)) return;

        $this->jobs->markProcessing($job_id);

        $booking_id = absint($job->booking_id ?? 0);
        $notification_id = absint($job->notification_id ?? 0);
        if ($this->terminal($booking_id))
        {
            $this->finish($job, ReminderJob::STATUS_SKIPPED, 0, esc_html__('Booking is no longer eligible for reminders.', 'daytidy'));
            return;
        }

        if ($this->sessionStarted((string) ($job->session_starts_at ?? '')))
        {
            $this->finish($job, ReminderJob::STATUS_SKIPPED, 0, esc_html__('Session has already started.', 'daytidy'));
            return;
        }

        $notification_post = $notification_id ? get_post($notification_id) : null;
        if (!$notification_post || $notification_post->post_type !== NotificationPost::PT)
        {
            $this->finish($job, ReminderJob::STATUS_FAILED, 0, esc_html__('Notification template no longer exists.', 'daytidy'));
            return;
        }

        $notification = new Notification($notification_id);
        if ($notification_post->post_status !== 'publish'
            || !$notification->enabled()
            || $notification->type() !== Registry::TYPE_EMAIL
            || $notification->trigger() !== Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START
            || sanitize_key((string) ($job->trigger_key ?? '')) !== Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START
        )
        {
            $this->finish($job, ReminderJob::STATUS_SKIPPED, 0, esc_html__('Notification template is no longer eligible for reminders.', 'daytidy'));
            return;
        }

        try
        {
            $results = $this->sender->send(
                $notification,
                new Booking($booking_id),
                sanitize_key((string) ($job->recipient_context ?? '')),
                [
                    'source' => DeliveryLog::SOURCE_REMINDER,
                ]
            );
        }
        catch (\Throwable $e)
        {
            $this->finish($job, ReminderJob::STATUS_FAILED, 0, $e->getMessage());
            return;
        }

        $log_ids = isset($results['log_ids']) && is_array($results['log_ids']) ? array_map('absint', $results['log_ids']) : [];
        $log_id = $log_ids[0] ?? 0;
        $error = !empty($results['messages']) ? implode("\n", array_map('strval', (array) $results['messages'])) : '';

        if (!empty($results['sent'])) $this->finish($job, ReminderJob::STATUS_SENT, $log_id, $error);
        else if (!empty($results['failed'])) $this->finish($job, ReminderJob::STATUS_FAILED, $log_id, $error);
        else if (!empty($results['skipped'])) $this->finish($job, ReminderJob::STATUS_SKIPPED, $log_id, $error);
        else $this->finish($job, ReminderJob::STATUS_FAILED, $log_id, $error);
    }

    public function sweep(): void
    {
        foreach ($this->jobs->due(50) as $job)
        {
            $this->processJob(absint($job->id ?? 0));
        }
    }

    /**
     * @param object $job
     */
    private function finish($job, string $status, int $log_id, string $error): void
    {
        $job_id = absint($job->id ?? 0);
        $this->jobs->finish($job_id, $status, $log_id, $error);

        do_action('DayTidy/A__DayTidy/Notifications/Reminder__job_processed', $job_id, $status, $log_id, $error, $job);
    }

    private function scheduleJob(int $job_id, string $due_at): void
    {
        $timestamp = strtotime($due_at . ' UTC');
        if (!$timestamp) return;

        $timestamp = max(time() + 5, $timestamp);
        wp_clear_scheduled_hook(ReminderJob::CRON_HOOK, [$job_id]);
        if (!wp_next_scheduled(ReminderJob::CRON_HOOK, [$job_id]))
        {
            wp_schedule_single_event($timestamp, ReminderJob::CRON_HOOK, [$job_id]);
        }
    }

    private function terminal(int $booking_id): bool
    {
        if (!$booking_id) return true;

        $post = get_post($booking_id);
        if (!$post || $post->post_type !== BookingPost::PT) return true;
        if ($post->post_status === 'trash') return true;

        $status = (new StateService())->status($booking_id, StateService::DIMENSION_BOOKING);

        return in_array($status, BookingStatus::terminal(), true);
    }

    private function firstFutureSession(int $booking_id): string
    {
        $session = $this->firstFutureBookingSession($booking_id);
        if ($session !== '') return $session;

        $session = (string) $this->db->getVar($this->db->prepare(
            "SELECT MIN(`session_starts_at`)
             FROM `#__daytidy_booking_lines`
             WHERE `booking_post_id` = %d AND `session_starts_at` > %s",
            $booking_id,
            current_time('mysql', true)
        ));

        if ($session !== '') return $session;

        return '';
    }

    private function firstFutureBookingSession(int $booking_id): string
    {
        try
        {
            $sessions = (new Booking($booking_id))->getData()->getAllSessions();
        }
        catch (\Throwable $e)
        {
            return '';
        }

        $future_sessions = [];
        $now = current_time('timestamp', true);

        foreach ($sessions as $session)
        {
            if (!is_string($session) || $session === '') continue;

            $timestamp = strtotime($session . ' UTC');
            if (!$timestamp || $timestamp <= $now) continue;

            $future_sessions[$session] = $timestamp;
        }

        if (!$future_sessions) return '';

        asort($future_sessions, SORT_NUMERIC);

        return (string) array_key_first($future_sessions);
    }

    private function dueAt(Notification $notification, string $session): string
    {
        $schedule = $notification->reminderSchedule();
        $timestamp = strtotime($session . ' UTC');
        if (!$timestamp) $timestamp = time();

        $value = max(1, (int) $schedule['value']);
        $unit = $schedule['unit'];
        if ($unit === 'minutes') $timestamp -= $value * MINUTE_IN_SECONDS;
        else if ($unit === 'days') $timestamp -= $value * DAY_IN_SECONDS;
        else $timestamp -= $value * HOUR_IN_SECONDS;

        return gmdate('Y-m-d H:i:s', $timestamp);
    }

    private function sessionStarted(string $session): bool
    {
        $timestamp = strtotime($session . ' UTC');
        if (!$timestamp) return false;

        return $timestamp <= current_time('timestamp', true);
    }

    private function isEligibleNotification(int $notification_id): bool
    {
        $notification_post = $notification_id ? get_post($notification_id) : null;
        if (!$notification_post || $notification_post->post_type !== NotificationPost::PT || $notification_post->post_status !== 'publish')
        {
            return false;
        }

        $notification = new Notification($notification_id);

        return $notification->enabled()
            && $notification->type() === Registry::TYPE_EMAIL
            && $notification->trigger() === Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START;
    }

    private function scheduleNotificationForBooking(
        int $notification_id,
        int $booking_id,
        string $session = '',
        bool $refresh_sent = false
    ): void
    {
        if (!$this->isEligibleNotification($notification_id)) return;
        if ($this->terminal($booking_id)) return;

        if ($session === '') $session = $this->firstFutureSession($booking_id);
        if ($session === '') return;

        $notification = new Notification($notification_id);
        $due_at = $this->dueAt($notification, $session);

        foreach (Registry::contexts(Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START) as $context => $details)
        {
            $template = $notification->template($context);
            if (empty($template['active'])) continue;

            $job_id = $this->jobs->create([
                'notification_id' => $notification_id,
                'booking_id' => $booking_id,
                'trigger_key' => Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START,
                'recipient_context' => $context,
                'due_at' => $due_at,
                'session_starts_at' => $session,
                'refresh_sent' => $refresh_sent,
            ]);

            if ($job_id) $this->scheduleJob($job_id, $due_at);
        }
    }

    /**
     * @return int[]
     */
    private function futureBookingIds(): array
    {
        $booking_ids = array_map('absint', (array) $this->db->getCol(
            "SELECT DISTINCT `booking_post_id`
             FROM `#__daytidy_booking_lines`
             ORDER BY `booking_post_id` ASC"
        ));

        return array_values(array_filter($booking_ids, function (int $booking_id): bool
        {
            return $booking_id > 0 && $this->firstFutureSession($booking_id) !== '';
        }));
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
                    'value' => Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START,
                ],
                [
                    'key' => 'daytidy_notification_type',
                    'value' => Registry::TYPE_EMAIL,
                ],
            ],
        ]);

        return array_map('absint', $ids);
    }
}
