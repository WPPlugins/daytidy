<?php
namespace DayTidy\Modules\Booking\Core\Admin;

use DayTidy\Booking\StateService;
use DayTidy\DateTime as DayTidyDateTime;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\Db;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Resources\Repository as ResourcesRepository;
use DayTidy\Resources\Resource;
use DayTidy\Sessions\Session;
use DayTidy\TimeZone;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use WP_Post;

class BookingsCalendarEvents
{
    private const LIMIT = 500;
    private const GROUP_QUERY_LIMIT = 501;
    private const RANGE_PADDING = 'P2D';

    private Db $db;

    /**
     * @var array<int, string>
     */
    private array $resource_names = [];

    /**
     * @var array<int, DateTimeZone|null>
     */
    private array $booking_timezones = [];

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?: new Db();
    }

    /**
     * @return array{events: mixed[], has_more: bool}
     */
    public function events(string $start, string $end): array
    {
        $range = $this->requestRange($start, $end);
        if (!$range) return ['events' => [], 'has_more' => false];

        $result = $this->records($range);

        return [
            'events' => array_values(array_filter($this->eventsFromRecords($result['records']))),
            'has_more' => $result['has_more'],
        ];
    }

    public function validRange(string $start, string $end): bool
    {
        return $this->requestRange($start, $end) !== null;
    }

    /**
     * @return array<string, array<int, array{value: string, label: string}>>
     */
    public static function statusOptions(): array
    {
        return [
            StateService::DIMENSION_BOOKING => self::formatStatusOptions(BookingStatus::options()),
            StateService::DIMENSION_PAYMENT => self::formatStatusOptions(PaymentStatus::editableOptions()),
        ];
    }

    /**
     * @return array{statuses: array<string, array{value: string, label: string}>, classNames: string[]}
     */
    public static function statusPayload(int $booking_id): array
    {
        return self::statusPayloadFromState((new StateService())->state($booking_id));
    }

    /**
     * @param array<string, mixed> $state
     * @return string[]
     */
    public static function statusClassNames(array $state): array
    {
        return [
            'daytidy-bookings-calendar-event-booking-' . self::statusClassKey((string) ($state[StateService::DIMENSION_BOOKING] ?? BookingStatus::PENDING)),
            'daytidy-bookings-calendar-event-payment-' . self::statusClassKey((string) ($state[StateService::DIMENSION_PAYMENT] ?? PaymentStatus::UNPAID)),
        ];
    }

    /**
     * @return array{start: string, end: string, expanded_utc_start: string, expanded_utc_end: string}|null
     */
    private function requestRange(string $start, string $end): ?array
    {
        if (trim($start) === '' || trim($end) === '') return null;

        try
        {
            $timezone = wp_timezone();
            $start_at = new DateTimeImmutable($start, $timezone);
            $end_at = new DateTimeImmutable($end, $timezone);
        }
        catch (Throwable $e)
        {
            return null;
        }

        if ($start_at >= $end_at) return null;
        if (($end_at->getTimestamp() - $start_at->getTimestamp()) > 370 * 86400) return null;

        $utc = new DateTimeZone('UTC');
        $padding = new DateInterval(self::RANGE_PADDING);
        $utc_start = $start_at->setTimezone($utc);
        $utc_end = $end_at->setTimezone($utc);

        return [
            'start' => $start_at->format('Y-m-d H:i:s'),
            'end' => $end_at->format('Y-m-d H:i:s'),
            'expanded_utc_start' => $utc_start->sub($padding)->format('Y-m-d H:i:s'),
            'expanded_utc_end' => $utc_end->add($padding)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param array{start: string, end: string, expanded_utc_start: string, expanded_utc_end: string} $range
     * @return array{records: object[], has_more: bool}
     */
    private function records(array $range): array
    {
        $groups = [];
        $offset = 0;

        do
        {
            $batch = $this->groupRecords($range, $offset, self::GROUP_QUERY_LIMIT);
            if (!count($batch)) break;

            foreach ($this->displayRangeGroups($batch, $range['start'], $range['end']) as $group)
            {
                $groups[] = $group;
                if (count($groups) > self::LIMIT) break;
            }

            $offset += self::GROUP_QUERY_LIMIT;
        }
        while (count($groups) <= self::LIMIT && count($batch) === self::GROUP_QUERY_LIMIT);

        $has_more = count($groups) > self::LIMIT;
        if ($has_more) $groups = array_slice($groups, 0, self::LIMIT);
        if (!count($groups)) return ['records' => [], 'has_more' => false];

        $booking_lines = $this->db->table('daytidy_booking_lines');
        $posts = $this->db->table('posts');

        $placeholders = [];
        $values = [BookingPost::PT];

        foreach ($groups as $group)
        {
            $placeholders[] = '(%d, %s, %s)';
            $values[] = absint($group->booking_post_id ?? 0);
            $values[] = (string) ($group->session_starts_at ?? '');
            $values[] = (string) ($group->session_ends_at ?? '');
        }

        $records = $this->db->getResults($this->db->prepare(
            "SELECT l.*
            FROM {$booking_lines} l
            INNER JOIN {$posts} p ON p.ID = l.booking_post_id
            WHERE p.post_type = %s
            AND p.post_status NOT IN ('trash', 'auto-draft')
            AND (l.booking_post_id, l.session_starts_at, l.session_ends_at) IN (" . implode(', ', $placeholders) . ")
            ORDER BY l.session_starts_at ASC, l.booking_post_id ASC, l.id ASC
            ",
            $values
        ));

        return [
            'records' => $records,
            'has_more' => $has_more,
        ];
    }

    /**
     * @param array{start: string, end: string, expanded_utc_start: string, expanded_utc_end: string} $range
     * @return object[]
     */
    private function groupRecords(array $range, int $offset, int $limit): array
    {
        $booking_lines = $this->db->table('daytidy_booking_lines');
        $posts = $this->db->table('posts');

        return $this->db->getResults($this->db->prepare(
            "SELECT l.booking_post_id, MIN(l.offering_id) AS offering_id, l.session_starts_at, l.session_ends_at
            FROM {$booking_lines} l
            INNER JOIN {$posts} p ON p.ID = l.booking_post_id
            WHERE p.post_type = %s
            AND p.post_status NOT IN ('trash', 'auto-draft')
            AND l.session_ends_at > %s
            AND l.session_starts_at < %s
            GROUP BY l.booking_post_id, l.session_starts_at, l.session_ends_at
            ORDER BY l.session_starts_at ASC, l.booking_post_id ASC, l.session_ends_at ASC
            LIMIT %d OFFSET %d
            ",
            BookingPost::PT,
            $range['expanded_utc_start'],
            $range['expanded_utc_end'],
            $limit,
            $offset
        ));
    }

    /**
     * @param object[] $groups
     * @return object[]
     */
    private function displayRangeGroups(array $groups, string $start, string $end): array
    {
        $filtered = [];

        foreach ($groups as $group)
        {
            $timezone = $this->groupTimezone($group);
            $display_start = $this->localDate((string) ($group->session_starts_at ?? ''), $timezone, 'Y-m-d H:i:s');
            $display_end = $this->localDate((string) ($group->session_ends_at ?? ''), $timezone, 'Y-m-d H:i:s');

            if ($display_end <= $start || $display_start >= $end) continue;

            $filtered[] = $group;
        }

        return $filtered;
    }

    /**
     * @param object[] $records
     * @return mixed[]
     */
    private function eventsFromRecords(array $records): array
    {
        $groups = [];

        foreach ($records as $record)
        {
            $booking_id = absint($record->booking_post_id ?? 0);
            $start = (string) ($record->session_starts_at ?? '');
            $end = (string) ($record->session_ends_at ?? '');
            if ($booking_id <= 0 || $start === '' || $end === '') continue;

            $appointment_id = (string) ($record->appointment_id ?? '');
            $key = $booking_id . '|' . $start . '|' . $end . '|' . $appointment_id;
            if (!isset($groups[$key]))
            {
                $groups[$key] = [
                    'booking_id' => $booking_id,
                    'appointment_id' => $appointment_id,
                    'start' => $start,
                    'end' => $end,
                    'offering_id' => absint($record->offering_id ?? 0),
                    'quantity' => 0,
                    'option_ids' => [],
                    'resource_ids' => [],
                ];
            }

            $groups[$key]['quantity'] += max(0, absint($record->quantity ?? 0));

            $option_id = absint($record->option_id ?? 0);
            if ($option_id > 0) $groups[$key]['option_ids'][$option_id] = $option_id;

            $resource_id = absint($record->resource_id ?? 0);
            if ($resource_id > 0) $groups[$key]['resource_ids'][$resource_id] = $resource_id;
        }

        return array_map([$this, 'eventFromGroup'], array_values($groups));
    }

    /**
     * @param array<string, mixed> $group
     * @return mixed[]|null
     */
    private function eventFromGroup(array $group): ?array
    {
        $booking_id = absint($group['booking_id'] ?? 0);
        $post = get_post($booking_id);
        if (!($post instanceof WP_Post)) return null;

        $booking = new BookingEntity($booking_id);
        $offering_title = $this->offeringTitle($booking, absint($group['offering_id'] ?? 0));
        $timezone = $this->offeringTimezone($booking, absint($group['offering_id'] ?? 0));
        $ref = $booking->refId();
        $customer = $this->customerName($booking_id, $post);
        $display_window = $this->displayWindow($booking, $group);
        $session = $this->sessionLabel($display_window['start'], $display_window['end'], $timezone);
        $state = (new StateService())->state($booking_id);
        $details = $this->details($booking, $post, $group, $offering_title, $ref, $customer, $session, $state);
        $status_payload = self::statusPayloadFromState($state);
        $booking_status = self::statusClassKey((string) ($state[StateService::DIMENSION_BOOKING] ?? BookingStatus::PENDING));
        $payment_status = self::statusClassKey((string) ($state[StateService::DIMENSION_PAYMENT] ?? PaymentStatus::UNPAID));

        return [
            'id' => $booking_id . '-' . md5((string) $group['start'] . (string) $group['end'] . (string) ($group['appointment_id'] ?? '')),
            'title' => self::plainText($customer),
            'start' => $this->calendarDate($display_window['start'], $timezone),
            'end' => $this->calendarDate($display_window['end'], $timezone),
            'classNames' => $status_payload['classNames'],
            'extendedProps' => [
                'bookingId' => $booking_id,
                'reference' => $ref !== '' ? $ref : '#' . $booking_id,
                'offering' => self::plainText($offering_title),
                'customer' => self::plainText($customer),
                'session' => self::plainText($session),
                'bookingStatus' => $booking_status,
                'paymentStatus' => $payment_status,
                'editUrl' => admin_url('post.php?post=' . $booking_id . '&action=edit'),
                'details' => $details,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $group
     * @return array{start: string, end: string}
     */
    private function displayWindow(BookingEntity $booking, array $group): array
    {
        $fallback = [
            'start' => (string) ($group['start'] ?? ''),
            'end' => (string) ($group['end'] ?? ''),
        ];

        try
        {
            $offering = $booking->offering();
            if (!$offering) return $fallback;

            $data = $booking->getData();
            foreach (array_values($group['option_ids'] ?? []) as $option_id)
            {
                $option_id = absint($option_id);
                if ($option_id <= 0) continue;

                $option = $offering->getOptions()->get($option_id);
                if (!$option) continue;

                foreach ($data->sessionsForOption($option_id) as $session)
                {
                    $session = (string) $session;
                    $resource_window = $this->resourceWindow($offering, $option, $session);
                    if ($resource_window !== $fallback) continue;

                    return $this->sessionWindow($offering, $option, $session);
                }
            }
        }
        catch (Throwable $e)
        {
            // Fall back to stored booking-line windows for legacy or incomplete booking data.
        }

        return $fallback;
    }

    /**
     * @return array{start: string, end: string}
     */
    private function resourceWindow(OfferingEntity $offering, OfferingOption $option, string $session): array
    {
        $window = $this->sessionWindow($offering, $option, $session);
        $start = new DateTimeImmutable($window['start'], new DateTimeZone('UTC'));
        $end = new DateTimeImmutable($window['end'], new DateTimeZone('UTC'));

        if ($option->bufferBeforeMinutes() > 0)
        {
            $start = $start->sub(new DateInterval('PT' . $option->bufferBeforeMinutes() . 'M'));
        }

        if ($option->bufferAfterMinutes() > 0)
        {
            $end = $end->add(new DateInterval('PT' . $option->bufferAfterMinutes() . 'M'));
        }

        return [
            'start' => $start->format(DateTimeFormat::tech()),
            'end' => $end->format(DateTimeFormat::tech()),
        ];
    }

    /**
     * @return array{start: string, end: string}
     */
    private function sessionWindow(OfferingEntity $offering, ?OfferingOption $option, string $session): array
    {
        $utc = new DateTimeZone('UTC');
        $start = new DateTimeImmutable($session, $utc);
        $end = $this->sessionEnd($offering, $option, $session, $start);

        if ($end <= $start) $end = $start->add(new DateInterval('PT1M'));

        return [
            'start' => $start->format(DateTimeFormat::tech()),
            'end' => $end->format(DateTimeFormat::tech()),
        ];
    }

    private function sessionEnd(
        OfferingEntity $offering,
        ?OfferingOption $option,
        string $session,
        DateTimeImmutable $start
    ): DateTimeImmutable
    {
        $utc = new DateTimeZone('UTC');

        if ($option && $option->durationMinutes() > 0)
        {
            return $start->add(new DateInterval('PT' . $option->durationMinutes() . 'M'));
        }

        try
        {
            $session_object = Session::getByTimestamp($session, $offering);
            if ($session_object)
            {
                return new DateTimeImmutable($session_object->endDateTime(DateTimeFormat::tech(), $utc), $utc);
            }
        }
        catch (Throwable $e)
        {
            // Fall back to the offering interval when the session record is unavailable.
        }

        return $start->add($offering->getInterval());
    }

    private function calendarDate(string $utc, ?DateTimeZone $timezone): string
    {
        return $this->localDate($utc, $timezone, 'Y-m-d\TH:i:s');
    }

    private function localDate(string $utc, ?DateTimeZone $timezone, string $format): string
    {
        try
        {
            $datetime = new DateTimeImmutable($utc, new DateTimeZone('UTC'));

            return $datetime->setTimezone($timezone ?: wp_timezone())->format($format);
        }
        catch (Throwable $e)
        {
            return get_date_from_gmt($utc, $format);
        }
    }

    private function offeringTitle(BookingEntity $booking, int $offering_id): string
    {
        try
        {
            $offering = $booking->offering();
            // translators: Placeholder values.
            if ($offering) return get_the_title($offering->id()) ?: sprintf(esc_html__('Offering #%d', 'daytidy'), $offering->id());
        }
        catch (Throwable $e)
        {
            // Missing offering records should not break the operations calendar.
        }

        return $offering_id > 0
            // translators: Placeholder values.
            ? (get_the_title($offering_id) ?: sprintf(esc_html__('Offering #%d', 'daytidy'), $offering_id))
            : esc_html__('Unknown offering', 'daytidy');
    }

    private function groupTimezone(object $group): ?DateTimeZone
    {
        $booking_id = absint($group->booking_post_id ?? 0);
        if ($booking_id <= 0) return $this->offeringIdTimezone(absint($group->offering_id ?? 0));

        if (array_key_exists($booking_id, $this->booking_timezones)) return $this->booking_timezones[$booking_id];

        $this->booking_timezones[$booking_id] = $this->offeringTimezone(
            new BookingEntity($booking_id),
            absint($group->offering_id ?? 0)
        );

        return $this->booking_timezones[$booking_id];
    }

    private function offeringTimezone(BookingEntity $booking, int $offering_id): ?DateTimeZone
    {
        try
        {
            $offering = $booking->offering();
            if ($offering) return $offering->getTimeZone();
        }
        catch (Throwable $e)
        {
            // Fall back to the site timezone if the offering timezone is unavailable.
        }

        return $this->offeringIdTimezone($offering_id);
    }

    private function offeringIdTimezone(int $offering_id): ?DateTimeZone
    {
        if ($offering_id <= 0) return null;

        try
        {
            return TimeZone::entity($offering_id);
        }
        catch (Throwable $e)
        {
            return null;
        }
    }

    private function customerName(int $booking_id, WP_Post $post): string
    {
        $name = trim((string) get_post_meta($booking_id, 'daytidy_first_name', true) . ' ' . (string) get_post_meta($booking_id, 'daytidy_last_name', true));
        if ($name !== '') return $name;

        $email = sanitize_email((string) get_post_meta($booking_id, 'daytidy_email', true));
        if ($email !== '') return $email;

        return $post->post_title !== '' ? $post->post_title : esc_html__('Guest', 'daytidy');
    }

    private function sessionLabel(string $start, string $end, ?DateTimeZone $timezone): string
    {
        $start_label = DayTidyDateTime::render($start, DateTimeFormat::wp(), $timezone);
        $end_label = DayTidyDateTime::render($end, (string) get_option('time_format'), $timezone);

        return sprintf('%s - %s', $start_label, $end_label);
    }

    /**
     * @param array<string, mixed> $group
     * @param array<string, mixed> $state
     * @return mixed[]
     */
    private function details(
        BookingEntity $booking,
        WP_Post $post,
        array $group,
        string $offering_title,
        string $ref,
        string $customer,
        string $session,
        array $state
    ): array
    {
        return [
            $this->detail(esc_html__('Booking', 'daytidy'), $ref !== '' ? $ref : '#' . $post->ID),
            $this->detail(esc_html__('Offering', 'daytidy'), $offering_title),
            $this->detail(esc_html__('Customer', 'daytidy'), $customer),
            $this->detail(esc_html__('Participants', 'daytidy'), (string) $this->participants($booking, absint($group['quantity'] ?? 0))),
            $this->detail(esc_html__('Options', 'daytidy'), $this->optionSummary($booking, array_values($group['option_ids'] ?? []))),
            $this->detail(esc_html__('Session', 'daytidy'), $session),
            $this->detail(esc_html__('Resources', 'daytidy'), $this->resourceSummary(array_values($group['resource_ids'] ?? []))),
            $this->statusDetail(StateService::DIMENSION_BOOKING, esc_html__('Booking Status', 'daytidy'), $state),
            $this->statusDetail(StateService::DIMENSION_PAYMENT, esc_html__('Payment Status', 'daytidy'), $state),
        ];
    }

    /**
     * @param array<string, mixed> $state
     * @return array{label: string, value: string, control?: array{dimension: string, value: string}}
     */
    private function statusDetail(string $dimension, string $label, array $state): array
    {
        $statuses = self::statusPayloadFromState($state)['statuses'];
        $status = $statuses[$dimension] ?? ['value' => '', 'label' => 'N/A'];
        if ($dimension === StateService::DIMENSION_PAYMENT && $status['value'] === PaymentStatus::PARTIALLY_PAID)
            return $this->detail($label, $status['label']);

        return $this->detail($label, $status['label'], [
            'dimension' => $dimension,
            'value' => $status['value'],
        ]);
    }

    /**
     * @param array{dimension: string, value: string}|null $control
     * @return array{label: string, value: string, control?: array{dimension: string, value: string}}
     */
    private function detail(string $label, string $value, ?array $control = null): array
    {
        $detail = [
            'label' => self::plainText($label),
            'value' => self::plainText($value),
        ];

        if ($control !== null) $detail['control'] = $control;

        return $detail;
    }

    private function participants(BookingEntity $booking, int $quantity): int
    {
        try
        {
            return max($quantity, $booking->getData()->getTotalParticipants());
        }
        catch (Throwable $e)
        {
            return $quantity;
        }
    }

    /**
     * @param int[] $option_ids
     */
    private function optionSummary(BookingEntity $booking, array $option_ids): string
    {
        $labels = [];

        try
        {
            $offering = $booking->offering();
            foreach ($option_ids as $option_id)
            {
                $option_id = absint($option_id);
                if ($option_id <= 0) continue;

                $option = $offering ? $offering->getOptions()->get($option_id) : null;
                // translators: Placeholder values.
                $labels[] = $option ? $option->title() : sprintf(esc_html__('Option #%d', 'daytidy'), $option_id);
            }
        }
        catch (Throwable $e)
        {
            // Option labels are helpful context, but the event can still render without them.
        }

        return count($labels) ? implode(', ', array_unique($labels)) : esc_html__('N/A', 'daytidy');
    }

    /**
     * @param int[] $resource_ids
     */
    private function resourceSummary(array $resource_ids): string
    {
        $names = [];

        foreach ($resource_ids as $resource_id)
        {
            $resource_id = absint($resource_id);
            if ($resource_id <= 0) continue;

            $names[] = $this->resourceName($resource_id);
        }

        $names = array_filter(array_unique($names));

        return count($names) ? implode(', ', $names) : esc_html__('N/A', 'daytidy');
    }

    private function resourceName(int $resource_id): string
    {
        if (isset($this->resource_names[$resource_id])) return $this->resource_names[$resource_id];

        $resource = (new ResourcesRepository($this->db))->resource($resource_id);
        $this->resource_names[$resource_id] = $resource instanceof Resource
            ? $resource->name()
            // translators: Placeholder values.
            : sprintf(esc_html__('Resource #%d', 'daytidy'), $resource_id);

        return $this->resource_names[$resource_id];
    }

    public static function statusClassKey(string $status): string
    {
        return str_replace('_', '-', sanitize_html_class($status));
    }

    /**
     * @param array<int|string, string> $options
     * @return array<int, array{value: string, label: string}>
     */
    private static function formatStatusOptions(array $options): array
    {
        $formatted = [];

        foreach ($options as $value => $label)
        {
            $formatted[] = [
                'value' => (string) $value,
                'label' => self::plainText((string) $label),
            ];
        }

        return $formatted;
    }

    /**
     * @param array<string, mixed> $state
     * @return array{statuses: array<string, array{value: string, label: string}>, classNames: string[]}
     */
    private static function statusPayloadFromState(array $state): array
    {
        $booking = (string) ($state[StateService::DIMENSION_BOOKING] ?? BookingStatus::PENDING);
        $payment = (string) ($state[StateService::DIMENSION_PAYMENT] ?? PaymentStatus::UNPAID);

        return [
            'statuses' => [
                StateService::DIMENSION_BOOKING => [
                    'value' => $booking,
                    'label' => self::plainText(BookingStatus::label($booking)),
                ],
                StateService::DIMENSION_PAYMENT => [
                    'value' => $payment,
                    'label' => self::plainText(PaymentStatus::label($payment)),
                ],
            ],
            'classNames' => self::statusClassNames($state),
        ];
    }

    private static function plainText(string $value): string
    {
        $charset = get_bloginfo('charset') ?: 'UTF-8';
        $decoded = $value;

        for ($i = 0; $i < 3; $i++)
        {
            $next = html_entity_decode($decoded, ENT_QUOTES, $charset);
            if ($next === $decoded) break;

            $decoded = $next;
        }

        return $decoded;
    }
}
