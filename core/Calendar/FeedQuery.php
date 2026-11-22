<?php
namespace DayTidy\Calendar;

use DayTidy\Data\BookingStatus;
use DayTidy\Db;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Resources\Repository as ResourcesRepository;
use DayTidy\Resources\Resource;
use DayTidy\Sessions\Session;
use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Throwable;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use WP_Post;

class FeedQuery
{
    private const LIMIT = 1000;
    private const DEFAULT_LOOKBACK = 'P1Y';
    private const DEFAULT_LOOKAHEAD = 'P10Y';

    private Db $db;

    /**
     * @var array<int, string>
     */
    private array $resource_names = [];

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?: new Db();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function events(string $scope, int $id = 0): array
    {
        $range = $this->defaultRange();
        $args = [
            'scope' => $scope,
            'id' => $id,
            'limit' => self::LIMIT,
            'from' => $range['from'],
            'now' => $range['now'],
            'to' => $range['to'],
        ];

        /**
         * @param array<string, mixed> $args
         */
        $args = (array) apply_filters('DayTidy/F__DayTidy/Calendar/FeedQuery__args/args', $args);

        return $this->eventsFromRecords($this->records($args));
    }

    /**
     * @param array<string, mixed> $args
     * @return object[]
     */
    private function records(array $args): array
    {
        $scope = sanitize_key((string) ($args['scope'] ?? TokenService::SCOPE_ALL));
        $id = absint($args['id'] ?? 0);
        $limit = max(1, min(5000, absint($args['limit'] ?? self::LIMIT)));
        $from = $this->dateArg($args['from'] ?? '');
        $now = $this->dateArg($args['now'] ?? '');
        $to = $this->dateArg($args['to'] ?? '');
        $booking_lines = $this->db->table('daytidy_booking_lines');
        $posts = $this->db->table('posts');
        $where = [
            'p.post_type = %s',
            "p.post_status NOT IN ('trash', 'auto-draft')",
        ];
        $values = [BookingPost::PT];

        if ($scope === TokenService::SCOPE_OFFERING && $id > 0)
        {
            $where[] = 'l.offering_id = %d';
            $values[] = $id;
        }
        else if ($scope === TokenService::SCOPE_RESOURCE && $id > 0)
        {
            $where[] = 'l.resource_id = %d';
            $values[] = $id;
        }

        if ($from !== '')
        {
            $where[] = 'l.session_ends_at >= %s';
            $values[] = $from;
        }

        if ($to !== '')
        {
            $where[] = 'l.session_starts_at <= %s';
            $values[] = $to;
        }

        $pivot = $now !== '' ? $now : gmdate('Y-m-d H:i:s');
        $values[] = $pivot;
        $values[] = $pivot;
        $values[] = $pivot;
        $values[] = $limit;

        return $this->db->getResults($this->db->prepare(
            "SELECT l.*
            FROM {$booking_lines} l
            INNER JOIN {$posts} p ON p.ID = l.booking_post_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY
                CASE WHEN l.session_ends_at >= %s THEN 0 ELSE 1 END ASC,
                CASE WHEN l.session_ends_at >= %s THEN l.session_starts_at END ASC,
                CASE WHEN l.session_ends_at < %s THEN l.session_starts_at END DESC,
                l.booking_post_id ASC,
                l.id ASC
            LIMIT %d",
            $values
        ));
    }

    /**
     * @return array{from: string, now: string, to: string}
     */
    private function defaultRange(): array
    {
        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $utc);

        return [
            'from' => $now->sub(new DateInterval(self::DEFAULT_LOOKBACK))->format('Y-m-d H:i:s'),
            'now' => $now->format('Y-m-d H:i:s'),
            'to' => $now->add(new DateInterval(self::DEFAULT_LOOKAHEAD))->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param mixed $value
     */
    private function dateArg($value): string
    {
        if ($value instanceof DateTimeInterface)
        {
            return (new DateTimeImmutable('@' . $value->getTimestamp()))
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');
        }

        if (!is_scalar($value)) return '';

        $value = trim((string) $value);
        if ($value === '') return '';

        try
        {
            return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        }
        catch (Throwable $e)
        {
            return '';
        }
    }

    /**
     * @param object[] $records
     * @return array<int, array<string, mixed>>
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
                    'option_ids' => [],
                    'resource_ids' => [],
                    'booking_status' => (string) ($record->booking_status ?? BookingStatus::PENDING),
                ];
            }

            $option_id = absint($record->option_id ?? 0);
            if ($option_id > 0) $groups[$key]['option_ids'][$option_id] = $option_id;

            $resource_id = absint($record->resource_id ?? 0);
            if ($resource_id > 0) $groups[$key]['resource_ids'][$resource_id] = $resource_id;
        }

        $events = [];
        foreach ($groups as $group)
        {
            $event = $this->eventFromGroup($group);
            if ($event) $events[] = $event;
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $group
     * @return array<string, mixed>
     */
    private function eventFromGroup(array $group): array
    {
        $booking_id = absint($group['booking_id'] ?? 0);
        $post = get_post($booking_id);
        if (!($post instanceof WP_Post)) return [];

        $booking = new BookingEntity($booking_id);
        $ref = $booking->refId();
        $offering_title = $this->offeringTitle($booking, absint($group['offering_id'] ?? 0));
        $option_summary = $this->optionSummary($booking, array_values($group['option_ids'] ?? []));
        $resource_summary = $this->resourceSummary(array_values($group['resource_ids'] ?? []));
        $status = $this->icsStatus((string) ($group['booking_status'] ?? BookingStatus::PENDING));
        $reference = $ref !== '' ? $ref : '#' . $booking_id;
        $display_window = $this->displayWindow($booking, $group);

        return [
            'uid' => $this->uid($booking_id, (string) $group['start'], (string) $group['end'], $ref . (string) ($group['appointment_id'] ?? '')),
            'start' => $this->utcDate($display_window['start']),
            'end' => $this->utcDate($display_window['end']),
            // translators: Placeholder values.
            'summary' => sprintf(esc_html__('Booking %1$s - %2$s', 'daytidy'), $reference, $offering_title),
            'description' => implode("\n", array_filter([
                // translators: Placeholder values.
                sprintf(esc_html__('Booking Ref: %s', 'daytidy'), $reference),
                // translators: Placeholder values.
                sprintf(esc_html__('Offering: %s', 'daytidy'), $offering_title),
                // translators: Placeholder values.
                $option_summary !== '' ? sprintf(esc_html__('Options: %s', 'daytidy'), $option_summary) : '',
                // translators: Placeholder values.
                $resource_summary !== '' ? sprintf(esc_html__('Resources: %s', 'daytidy'), $resource_summary) : '',
                // translators: Placeholder values.
                sprintf(esc_html__('Booking Status: %s', 'daytidy'), BookingStatus::label((string) ($group['booking_status'] ?? BookingStatus::PENDING))),
            ])),
            'status' => $status,
            'url' => admin_url('post.php?post=' . $booking_id . '&action=edit'),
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

    private function utcDate(string $value): DateTimeImmutable
    {
        try
        {
            return new DateTimeImmutable($value, new DateTimeZone('UTC'));
        }
        catch (Throwable $e)
        {
            return new DateTimeImmutable('@0');
        }
    }

    private function uid(int $booking_id, string $start, string $end, string $ref): string
    {
        $host = wp_parse_url(home_url('/'), PHP_URL_HOST);

        return 'daytidy-booking-' . $booking_id . '-' . md5($start . '|' . $end . '|' . $ref) . '@' . ($host ?: 'daytidy');
    }

    private function icsStatus(string $status): string
    {
        if (in_array($status, [BookingStatus::CONFIRMED, BookingStatus::COMPLETED], true)) return 'CONFIRMED';
        if (in_array($status, [BookingStatus::CANCELLED, BookingStatus::DECLINED, BookingStatus::FAILED, BookingStatus::EXPIRED], true)) return 'CANCELLED';

        return 'TENTATIVE';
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
            // Fall through to the stored offering id.
        }

        return $offering_id > 0
            // translators: Placeholder values.
            ? (get_the_title($offering_id) ?: sprintf(esc_html__('Offering #%d', 'daytidy'), $offering_id))
            : esc_html__('Unknown offering', 'daytidy');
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
            // Feed events can still be exported when option labels are unavailable.
        }

        return implode(', ', array_unique(array_filter($labels)));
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

        return implode(', ', array_unique(array_filter($names)));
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
}
