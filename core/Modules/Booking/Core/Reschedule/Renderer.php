<?php

namespace DayTidy\Modules\Booking\Core\Reschedule;

use DayTidy\Booking\Draft;
use DayTidy\Booking\Rescheduler;
use DayTidy\Data\BookingMethods;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Plugin\Profile;
use DayTidy\Sessions\Session;
use DateTimeImmutable;
use DateTimeZone;
use Webilia\WP\Formats\Date as DateFormat;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use Webilia\WP\Formats\Time as TimeFormat;
use Webilia\WP\Traits\View;
use Webilia\UI\Notice;

class Renderer
{
    use View;

    public const PREVIEW_ACTION = 'daytidy-admin-booking-reschedule-preview';
    public const SAVE_ACTION = 'daytidy-admin-booking-reschedule-save';
    public const NONCE_ACTION = 'daytidy-admin-booking-reschedule';

    public function __construct()
    {
        self::$profile = Profile::getInstance();
    }

    public function initial(int $post_id): string
    {
        return self::view()->render('metaboxes.booking.reschedule', [
            'booking_id' => $post_id,
            'nonce' => wp_create_nonce(self::NONCE_ACTION),
            'preview_action' => self::PREVIEW_ACTION,
            'save_action' => self::SAVE_ACTION,
            'content' => $this->content($post_id, $this->defaultData($post_id), false),
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function content(int $booking_id, array $data, bool $show_errors = true): string
    {
        $booking = new BookingEntity($booking_id);
        $rescheduler = new Rescheduler();
        $draft = $rescheduler->draftFromData($booking, $data);

        if (!$draft)
        {
            return Notice::render(['tone' => 'danger', 'message_html' => wp_kses_post(esc_html__('Booking could not be loaded for rescheduling.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]);
        }

        $offering = $draft->getOffering();
        $method = $draft->getBookingMethod();
        $selected_date = sanitize_text_field((string) ($data['date'] ?? ''));
        $errors = $show_errors ? $rescheduler->previewErrors($booking_id, $data) : [];
        $dates = $this->dates($draft);
        $sessions = $this->sessions($draft);
        $blocked_message = $this->blockedMessage($method, $dates, $sessions);

        return self::view()->render('metaboxes.booking.reschedule-content', [
            'booking_id' => $booking_id,
            'booking' => $booking,
            'data' => $data,
            'draft' => $draft,
            'method' => $method,
            'offering' => $offering,
            'current_sessions' => $booking->sessionSummary(),
            'current_resources' => $booking->resourcesSummary(),
            'dates' => $dates,
            'times' => $method === BookingMethods::DATE_TIME_OPTION ? $this->times($draft, $selected_date) : [],
            'sessions' => $sessions,
            'resources' => $draft->getResourceRequirements(),
            'errors' => $errors,
            'blocked_message' => $blocked_message,
        ]);
    }

    /**
     * @return mixed[]
     */
    public function defaultData(int $booking_id): array
    {
        $booking = new BookingEntity($booking_id);
        $draft = $booking->getData();
        $data = [
            'resources' => $draft->getResources(),
            'appointments' => $draft->getAppointments(),
            'appointment_mode' => $draft->getAppointmentMode(),
            'reason' => '',
            'send_notifications' => 0,
        ];

        if ($draft->getBookingMethod() === BookingMethods::DATE_TIME_OPTION)
        {
            [$date, $time] = $this->dateTimeFromSession($draft);
            $data['date'] = $date;
            $data['time'] = $time;
        }
        else if ($draft->getBookingMethod() === BookingMethods::OPTION_SESSION)
        {
            $data['option_sessions'] = $draft->getOptionSessions();
        }
        else
        {
            $data['sessions'] = $draft->getAllSessions();
        }

        return $data;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function dateTimeFromSession(Draft $draft): array
    {
        $first = $draft->getFirstSession();
        if (!$first) return ['', ''];

        $date = new DateTimeImmutable($first, new DateTimeZone('UTC'));
        $date = $date->setTimezone($draft->getOffering()->getTimeZone());

        return [
            $date->format(DateFormat::tech()),
            $date->format(TimeFormat::tech()),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function dates(Draft $draft): array
    {
        $dates = [];
        foreach ($this->availableSessions($draft) as $session)
        {
            $date = $session->startDate(DateFormat::tech(), $draft->getOffering()->getTimeZone());
            $dates[$date] = $session->startDate(DateFormat::wp(), $draft->getOffering()->getTimeZone());
        }

        return $dates;
    }

    /**
     * @return array<string, string>
     */
    private function times(Draft $draft, string $date): array
    {
        $times = [];
        foreach ($this->availableSessions($draft) as $session)
        {
            if ($session->startDate(DateFormat::tech(), $draft->getOffering()->getTimeZone()) !== $date) continue;

            $time = $session->startTime(TimeFormat::tech(), $draft->getOffering()->getTimeZone());
            $times[$time] = $session->startTime(TimeFormat::wp(), $draft->getOffering()->getTimeZone());
        }

        return $times;
    }

    /**
     * @return array<string, string>
     */
    private function sessions(Draft $draft): array
    {
        $sessions = [];
        foreach ($this->availableSessions($draft) as $session)
        {
            $value = $session->startDateTime(DateTimeFormat::tech(), new DateTimeZone('UTC'));
            $sessions[$value] = $session->startDateTime(DateTimeFormat::wp(), $draft->getOffering()->getTimeZone());
        }

        return $sessions;
    }

    /**
     * @param array<string, string> $dates
     * @param array<string, string> $sessions
     */
    private function blockedMessage(
        string $method,
        array $dates,
        array $sessions
    ): string
    {
        $has_targets = $method === BookingMethods::DATE_TIME_OPTION ? count($dates) > 0 : count($sessions) > 0;
        if (!$has_targets)
        {
            return esc_html__('This booking cannot be rescheduled because the offering has no upcoming sessions.', 'daytidy');
        }

        return '';
    }

    /**
     * @return Session[]
     */
    private function availableSessions(Draft $draft): array
    {
        $sessions = [];
        foreach ($draft->getOffering()->getUpcomingSessions(100) as $session)
        {
            if ($session instanceof Session) $sessions[] = $session;
        }

        return $sessions;
    }
}
