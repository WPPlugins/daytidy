<?php

namespace DayTidy\Application\Owner;

use DateTimeImmutable;
use DateTimeZone;
use DayTidy\Application\BookingFields;
use DayTidy\Application\ConfigurationProjection;
use DayTidy\Application\OwnerAccess;
use DayTidy\Application\OwnerQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\Cancellation;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\StateService;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\Db;
use DayTidy\Entities\Booking;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;
use DayTidy\Posts\Booking as BookingPost;

/** Unique booking reads; no transport can turn these queries into a generic SQL tool. */
final class Bookings
{
    private OwnerAccess $actor;
    private Db $db;
    public function __construct(OwnerAccess $actor, ?Db $db = null) { $this->actor = $actor;
    $this->db = $db ?? new Db(); }

    public function authorize(int $id): void
    {
        $this->actor->assertScheduleRead();
        if ($this->actor->blogId() !== (int) get_current_blog_id()) throw new ServiceError('permission_denied');
        $post = get_post($id);
        if (!$post || $post->post_type !== BookingPost::PT || !in_array($post->post_status, ['publish', 'pending', 'draft', 'private', 'future'], true)
            || !current_user_can('edit_post', $id)) throw new ServiceError('booking_not_found');
    }

    public function revision(int $id): string
    {
        $this->authorize($id);
        $meta = $this->db->getResults($this->db->prepare('SELECT meta_key,meta_value FROM #__postmeta WHERE post_id=%d ORDER BY meta_id', $id), ARRAY_A);
        $this->check();
        $lines = $this->lines($id);
        return hash_hmac('sha256', serialize([$this->actor->blogId(), get_current_user_id(), get_post($id)->to_array(), $meta, $lines]), wp_salt('nonce'));
    }

    /**
     * Select distinct IDs before loading metadata. The position is a value, never a mutable row lookup.
     * @param array<mixed> $filters
     * @param array<mixed> $after
     * @return array<mixed>
     */
    public function page(Period $period, array $filters, int $limit = 20, ?array $after = null, ?DateTimeImmutable $upcomingFrom = null): array
    {
        $this->actor->assertScheduleRead();
        $where = [OwnerQueries::BOOKING_LINE_VISIBILITY];
        $args = [BookingPost::PT];
        $ranges = [];
        foreach ($period->windows() as [$from, $until])
        {
            $ranges[] = '(COALESCE(l.session_visible_ends_at,l.session_ends_at)>%s AND COALESCE(l.session_visible_starts_at,l.session_starts_at)<%s)';
            $args[] = $from;
            $args[] = $until;
        }

        $where[] = '(' . implode(' OR ', $ranges) . ')';
        foreach (['offering_id', 'resource_id', 'booking_status', 'payment_status'] as $key)
            if (isset($filters[$key])) { $where[] = "l.$key=%s";
            $args[] = $filters[$key]; }

        if (($filters['match'] ?? 'any_session_overlaps') === 'booking_starts_in_range')
        {
            $where[] = '(SELECT MIN(COALESCE(a.session_visible_starts_at,a.session_starts_at)) FROM #__daytidy_booking_lines a WHERE a.booking_post_id=p.ID)>=%s';
            $where[] = '(SELECT MIN(COALESCE(a.session_visible_starts_at,a.session_starts_at)) FROM #__daytidy_booking_lines a WHERE a.booking_post_id=p.ID)<%s';
            $args[] = $period->from->format('Y-m-d H:i:s');
            $args[] = $period->until->format('Y-m-d H:i:s');
        }

        if (isset($filters['customer']))
        {
            $where[] = "EXISTS (SELECT 1 FROM #__postmeta c WHERE c.post_id=p.ID AND c.meta_key IN ('daytidy_email','daytidy_first_name','daytidy_last_name','daytidy_ref') AND c.meta_value LIKE %s)";
            // Full names are stored together in the booking title; individual metadata supports exact email/reference candidates.
            $needle = '%' . $this->db->escLike($filters['customer']) . '%';
            $where[count($where) - 1] = '(' . end($where) . ' OR p.post_title LIKE %s)';
            $args[] = $needle;
            $args[] = $needle;
        }

        $having = '';
        if ($after) { $having = ' HAVING (starts_at>%s OR (starts_at=%s AND p.ID>%d))';
        $args[] = $after[0];
        $args[] = $after[0];
        $args[] = $after[1]; }

        $args[] = $limit + 1;
        $nextStart = '';
        if ($upcomingFrom !== null)
        {
            // Keep pagination/counts on all matches while finding the next future allocation in the same query.
            $nextStart = ',MIN(CASE WHEN COALESCE(l.session_visible_starts_at,l.session_starts_at)>=%s
                THEN COALESCE(l.session_visible_starts_at,l.session_starts_at) END) AS next_start';
            array_unshift($args, $upcomingFrom->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
        }

        $rows = $this->db->getResults($this->db->prepare('SELECT p.ID,MIN(COALESCE(l.session_visible_starts_at,l.session_starts_at)) AS starts_at' . $nextStart . '
            FROM #__posts p JOIN #__daytidy_booking_lines l ON l.booking_post_id=p.ID WHERE ' . implode(' AND ', $where) .
            ' GROUP BY p.ID' . $having . ' ORDER BY starts_at,p.ID LIMIT %d', $args), ARRAY_A);
        $this->check();
        $more = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $ids = array_map('intval', array_column($rows, 'ID'));
        if ($ids) { _prime_post_caches($ids, false, true);
update_meta_cache('post', $ids); }

        $offeringIds = [];
        foreach ($ids as $id) $offeringIds[] = (int) get_post_meta($id, 'daytidy_offering_id', true);
        if ($offeringIds) _prime_post_caches(array_unique($offeringIds), false, true);
        $items = [];
        foreach ($rows as $row)
        {
            $id = (int) $row['ID'];
            try { $this->authorize($id); }
            catch (ServiceError $error)
            {
                if (in_array($error->reason(), ['booking_not_found', 'permission_denied'], true)) continue;
                throw $error;
            }

            $items[] = $this->summary($id) + ['matching_start' => $this->timestamp($row['next_start'] ?? $row['starts_at'], $period->timezone)];
        }

        $this->actor->assertScheduleRead();
        $last = $rows ? end($rows) : null;
        return ['period' => $period->projection(), 'match' => $filters['match'] ?? 'any_session_overlaps', 'items' => $items,
            'after' => $more ? [$last['starts_at'], (int) $last['ID']] : null];
    }

    /**
     * @return array<mixed>
     */
    public function summary(int $id): array
    {
        $this->authorize($id);
        $state = (new StateService())->state($id);
        $offering = (int) get_post_meta($id, 'daytidy_offering_id', true);
        return ['booking_id' => $id, 'reference' => (string) get_post_meta($id, 'daytidy_ref', true),
            'offering_id' => $offering, 'offering_title' => wp_strip_all_tags(get_the_title($offering)),
            'customer' => ['first_name' => (string) get_post_meta($id, 'daytidy_first_name', true), 'last_name' => (string) get_post_meta($id, 'daytidy_last_name', true),
                'email' => (string) get_post_meta($id, 'daytidy_email', true)],
            'booking_status' => $state['booking'], 'payment_status' => $state['payment']];
    }

    /**
     * @param array<mixed> $context
     * @return array<mixed>
     */
    public function detail(int $id, ?DateTimeZone $timezone = null, array $context = []): array
    {
        $result = $this->summary($id);
        $booking = new Booking($id);
        $offering = $booking->offering();
        $zone = $timezone ?? ($offering ? $offering->getTimeZone() : wp_timezone());
        $draft = $booking->getData();
        $transaction = $booking->getTransaction();
        $fields = $offering ? new BookingFields($offering, $draft) : null;
        $result += ['timezone' => $zone->getName(), 'revision' => $this->revision($id), 'sessions' => [], 'options' => [],
            'currency' => $transaction->getCurrency(), 'amounts' => ['total' => $transaction->getTotal(), 'payable' => $transaction->getPayable()],
            'gateway' => $transaction->getGateway()->key(), 'booking_method' => $draft->getBookingMethod(),
            'fields' => $fields ? $this->fieldValues($draft->getForm(), $fields->descriptors('booking')) : [],
            'participants' => [], 'admin_url' => (string) get_edit_post_link($id, 'raw')];
        $payment = \DayTidy\Booking\DepositPayments::amounts($id);
        if ($payment) $result['payment_summary'] = $payment;
        foreach ($this->lines($id) as $line)
            $result['sessions'][] = ['option_id' => (int) $line['option_id'], 'resource_id' => (int) $line['resource_id'],
                'start' => $this->timestamp($line['starts_at'], $zone), 'end' => $this->timestamp($line['ends_at'], $zone)];
        foreach ($draft->getOptions() as $optionId => $quantity)
        {
            $option = $offering ? $offering->getOptions()->get((int) $optionId) : null;
            $result['options'][] = ['option_id' => (int) $optionId, 'quantity' => (int) $quantity,
                'label' => $option ? wp_strip_all_tags($option->title()) : ''];
        }

        $participants = $draft->getParticipants();
        if (count($participants) > 100) throw new ServiceError('booking_too_large');
        foreach ($participants as $row)
            $result['participants'][] = $fields ? $this->fieldValues($row, $fields->descriptors('participant')) : [];
        $result['cancellation'] = $this->cancellation($id, $context);
        $this->authorize($id);
        if (strlen(wp_json_encode($result)) > 262144) throw new ServiceError('booking_too_large');
        return $result;
    }

    /**
     * @param array<mixed> $context
     * @return array<mixed>
     */
    public function cancellation(int $id, array $context = []): array
    {
        $this->authorize($id);
        $code = (new Cancellation())->eligibility($id, $context + Status::context([]));
        return ['eligible' => $code === '', 'code' => $code, 'scope' => 'entire_booking', 'automatic_refund' => false,
            'payment_status_unchanged' => true, 'customer_cutoff_enforced' => false,
            'customer_cancellation_enabled' => PortalSettings::cancellationEnabled(), 'customer_cutoff_hours' => PortalSettings::cancellationCutoffHours(),
            'payment_held' => CheckoutReservation::hasCheckoutHold($id)];
    }

    /**
     * @return array<mixed>
     */
    public function lines(int $id): array
    {
        $rows = $this->db->getResults($this->db->prepare('SELECT id,option_id,resource_id,booking_status,payment_status,
            COALESCE(session_visible_starts_at,session_starts_at) AS starts_at,COALESCE(session_visible_ends_at,session_ends_at) AS ends_at
            FROM #__daytidy_booking_lines WHERE booking_post_id=%d ORDER BY starts_at,id LIMIT 201', $id), ARRAY_A);
        $this->check();
        if (count($rows) > 200) throw new ServiceError('booking_too_large');
        return $rows;
    }

    /**
     * @param array<mixed> $values
     * @param array<mixed> $descriptors
     * @return array<mixed>
     */
    private function fieldValues(array $values, array $descriptors): array
    {
        $result = [];
        foreach ($descriptors as $field)
            if ($field['agent_supported'] && array_key_exists($field['field_id'], $values))
                $result[] = ['field_id' => $field['field_id'], 'label' => $field['label'], 'value' => $values[$field['field_id']]];
        return $result;
    }

    /**
     * @return array<mixed>
     */
    private function timestamp(string $value, DateTimeZone $zone): array
    {
        $date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
        return ['utc' => $date->format('Y-m-d\TH:i:s\Z'), 'local' => $date->setTimezone($zone)->format('c')];
    }
    private function check(): void { if ($this->db->wpdb()->last_error) throw new ServiceError('temporarily_unavailable'); }
}
