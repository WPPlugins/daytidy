<?php

namespace DayTidy\Application;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use DayTidy\Data\BookingMethods;
use DayTidy\Booking\Appointments;
use DayTidy\Booking\Draft;
use DayTidy\Config;
use DayTidy\Data\Gateways;
use DayTidy\Data\RepeatTypes;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Db;
use DayTidy\Entities\Offering;
use DayTidy\Modules\Offering\Core\OfferingVisibility;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Interfaces\PaymentGateway\Gateway;
use DayTidy\Payment\PaymentGateway;
use DayTidy\Recurrence\IntradaySchedule;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\SchedulePicker\Availability;
use DayTidy\Sessions\Adapters\Adapter as SessionAdapter;
use DayTidy\Sessions\Session;
use WP_Post;

final class OfferingQueries
{
    private const SEARCH_BATCH_SIZE = 32;
    private const SEARCH_CANDIDATE_LIMIT = 2048;
    private const SEARCH_SECONDS = 1.5;

    public function search(string $query = '', int $limit = 20, int $after_id = 0): Page
    {
        Page::validateLimit($limit);
        if (!preg_match('/^.{0,200}$/usD', $query) || $after_id < 0) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $db = new Db();
        $search = '%' . $db->wpdb()->esc_like($query) . '%';
        $ids = $db->getCol($db->prepare(
            "SELECT p.ID FROM `#__posts` p
            WHERE p.post_type = %s AND p.post_status = 'publish' AND p.post_password = '' AND p.ID > %d
              AND (p.post_title LIKE %s OR p.post_excerpt LIKE %s OR p.post_content LIKE %s)
              AND NOT EXISTS (
                  SELECT 1 FROM `#__postmeta` m
                  WHERE m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = '0'
              )
            ORDER BY p.ID LIMIT %d",
            OfferingPost::PT, $after_id, $search, $search, $search, OfferingVisibility::META, $limit + 1
        ));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $items = [];
        foreach (array_slice($ids, 0, $limit) as $id)
        {
            try { $items[] = $this->summary($this->published((int) $id)); }
            catch (ServiceError $error)
            {
                if ($error->reason() !== ServiceError::NOT_FOUND) throw $error;
            }
        }

        return new Page($items, count($ids) > $limit ? (string) $ids[$limit - 1] : null);
    }

    public function published(int $id): Offering
    {
        $post = $id > 0 ? get_post($id) : null;
        if (!$post instanceof WP_Post || $post->post_type !== OfferingPost::PT
            || $post->post_status !== 'publish' || $post->post_password !== '' || !OfferingVisibility::value($id))
            throw new ServiceError(ServiceError::NOT_FOUND);

        return new Offering($id, Config::general());
    }

    /** Owner discovery uses canonical offerings independently of guest visibility settings. */
    public function ownerOffering(OwnerAccess $access, int $id): Offering
    {
        $access->assertScheduleRead();
        $post = get_post($id);
        if ($access->blogId() !== (int) get_current_blog_id() || !$post || $post->post_type !== OfferingPost::PT
            || !in_array($post->post_status, ['publish', 'private'], true)
            || ($access->offeringIds() !== null && !in_array($id, $access->offeringIds(), true)))
            throw new ServiceError(ServiceError::NOT_FOUND);
        return new Offering($id, Config::general());
    }

    public function ownerSearch(OwnerAccess $access, string $query, int $limit, int $after = 0): Page
    {
        $access->assertScheduleRead();
Page::validateLimit($limit);
        $db = new Db();
        $needle = '%' . $db->escLike($query) . '%';
        $ids = $db->getCol($db->prepare("SELECT ID FROM #__posts WHERE post_type=%s AND post_status IN ('publish','private')
            AND ID>%d AND post_title LIKE %s ORDER BY ID LIMIT %d", OfferingPost::PT, $after, $needle, $limit + 1));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if ($ids) _prime_post_caches(array_map('intval', $ids), false, true);
        $items = [];
        foreach (array_slice($ids, 0, $limit) as $id)
        {
            try { $items[] = $this->summary($this->ownerOffering($access, (int) $id)); }
            catch (ServiceError $error) { if ($error->reason() !== ServiceError::NOT_FOUND) throw $error; }
        }

        return new Page($items, count($ids) > $limit ? (string) $ids[$limit - 1] : null);
    }

    /** @return array<string, mixed> */
    public function detail(int $id, ?OwnerAccess $owner = null): array
    {
        $offering = $owner ? $this->ownerOffering($owner, $id) : $this->published($id);
        $engine = AvailabilityEngine::snapshot();
        $method = $offering->getBookingMethod();
        $this->requireAvailabilityMethod($method);
        $independent = Appointments::enabled($offering, $method);
        $options = [];
        foreach ($offering->getOptions()->all() as $option)
        {
            $maximum = BookingSelection::maximum($offering, $option, $engine, $independent);
            $minimum = max(0, $option->minToBuy());
            if ($maximum < 1 || ($independent && $maximum < $minimum)) continue;
            $resource_mode = $option->requiresResource() ? $option->resourceSelectionMode() : 'none';
            $row = [
                'option_id' => $option->id(),
                'label' => wp_html_excerpt($option->title(), 500),
                'min_quantity' => $minimum,
                'max_quantity' => $maximum,
                'seats_per_quantity' => max(1, $option->seats()),
                'resource_selection' => $resource_mode === ResourceSelectionModes::AUTO ? 'automatic' : $resource_mode,
            ];
            if ($resource_mode === ResourceSelectionModes::CUSTOMER)
                $row['resources'] = array_values(BookingSelection::publicResources($offering, $option, $engine));
            $options[] = $row;
        }

        $fields = new BookingFields($offering);
        $browser = $fields->requiresBrowser();
        $post = get_post($id);
        $detail = $this->summary($offering) + [
            'description' => wp_html_excerpt($post->post_excerpt ?: $post->post_content, 20000),
            'booking_method' => $method,
            'options' => $options,
            'gateways' => array_keys($this->bookingGateways()),
            'form_fields' => $fields->descriptors('booking'),
            'participant_fields' => $fields->descriptors('participant'),
            'agent_bookable' => !$browser,
            'next_action' => $browser ? $this->browserHandoff($offering) : ['type' => 'none'],
            'independent_appointments' => $independent,
        ];
        if ($independent) $detail['appointment_modes'] = BookingSelection::MODES;

        return $detail;
    }

    public function availability(int $offering_id, int $option_id, TimeRange $range, int $quantity = 1, ?int $resource_id = null, int $limit = 20, ?string $after = null): AvailabilityPage
    {
        Page::validateLimit($limit);
        $offering = $this->published($offering_id);
        $option = $offering->getOptions()->get($option_id);
        $engine = AvailabilityEngine::snapshot();
        $independent = Appointments::enabled($offering, $offering->getBookingMethod());
        if ($independent) $engine->forAppointments();
        if (!$option) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $maximum = BookingSelection::maximum($offering, $option, $engine, $independent);
        if ($quantity < 1 || ($independent && $quantity < $option->minToBuy()) || $quantity > $maximum)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $public = BookingSelection::publicResources($offering, $option, $engine);
        if ($resource_id !== null && !isset($public[$resource_id])) throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $after = $after === null ? null : TimeRange::instant($after);
        if ($after && ($after < $range->from() || $after >= $range->until()))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $slot_quantity = $independent ? 1 : $quantity;
        $appointments = $independent ? $this->availabilityAppointments($offering, $option_id, $resource_id, $engine) : null;
        $candidate = $appointments ? static fn(Session $session): bool => $appointments->suggestion(
            $session->startDateTime('Y-m-d H:i:s', new DateTimeZone('UTC')), $option_id . '_1'
        ) !== null : null;

        $scheduler = new Availability($offering, [$option_id => $slot_quantity], true, $engine, $candidate);
        $from = DateTime::createFromImmutable($after ? $after->modify('+1 second') : $range->from())
            ->setTimezone($offering->getTimeZone());
        $until = DateTime::createFromImmutable($range->until())->setTimezone($offering->getTimeZone());
        $slots = [];
        foreach ($scheduler->month($from, $until) as $session)
        {
            $start = DateTimeImmutable::createFromMutable($session->getStart());
            if ($start < $range->from() || $start >= $range->until() || ($after && $start <= $after)
                || ($independent && $start->getTimestamp() <= time())) continue;
            $slot = $this->slot($offering, $option, $session, $engine, $public, $quantity, $resource_id, $maximum, $independent);
            if ($slot !== null) $slots[$slot['starts_at']] = $slot;
        }

        ksort($slots);
        $items = array_slice(array_values($slots), 0, $limit);
        $resources = [];
        foreach ($items as $slot)
            foreach (($slot['resource_ids'] ?? []) as $id) $resources[$id] = $public[$id];

        return new AvailabilityPage(
            $offering_id, $range, new Page($items, count($slots) > $limit ? $items[$limit - 1]['starts_at'] : null),
            $option->requiresResource() && $option->resourceSelectionMode() === ResourceSelectionModes::CUSTOMER
                ? array_values($resources) : null
        );
    }

    /**
     * Search only matching local start intervals, with a bounded chronological scan.
     * @param array<int, array{resource_id: int, label: string}> $resources
     */
    public function findAvailableSlots(
        Offering $offering, int $option_id, AvailabilitySearch $search, int $quantity, ?int $resource_id,
        int $limit, ?string $resume, array &$resources
    ): Page
    {
        $deadline = microtime(true) + self::SEARCH_SECONDS;
        $method = $offering->getBookingMethod();
        $this->requireAvailabilityMethod($method);
        $option = $offering->getOptions()->get($option_id);
        if (!$option) throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $engine = AvailabilityEngine::snapshot();
        $independent = Appointments::enabled($offering, $method);
        if ($independent) $engine->forAppointments();
        $public = BookingSelection::publicResources($offering, $option, $engine);
        if ($resource_id !== null && !isset($public[$resource_id]))
            throw new ServiceError(ServiceError::RESOURCE_NOT_ELIGIBLE);

        $maximum = BookingSelection::maximum($offering, $option, $engine, $independent);
        if ($quantity < 1 || ($independent && $quantity < $option->minToBuy()) || $quantity > $maximum)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        // Shared sessions below the configured minimum still need the canonical
        // minimum calculation across all eligible resources.
        if ($resource_id !== null && ($independent || $quantity >= $option->minToBuy()))
            $engine->restrictSearchResource($resource_id);

        $appointments = $independent ? $this->availabilityAppointments($offering, $option_id, $resource_id, $engine) : null;
        $slot_quantity = $independent ? 1 : $quantity;
        $adapter = SessionAdapter::get($offering);
        $position = $resume === null ? null : TimeRange::instant($resume);
        $remaining = self::SEARCH_CANDIDATE_LIMIT;
        $batch_limit = self::SEARCH_BATCH_SIZE;
        $slots = [];
        $resources = $public;
        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $utc);
        if ($independent && (!$position || $position <= $now)) $position = $now->modify('+1 second');

        foreach ($search->windows() as [$start, $end])
        {
            $start = $position && $position > $start ? $position : $start;
            while ($start < $end)
            {
                if (count($slots) >= $limit || $remaining <= 0 || microtime(true) >= $deadline)
                    return new Page($slots, BookingSelection::timestamp($start));

                $covered = $adapter->searchCoverage($start, $end, $deadline);
                if ($start >= $covered || microtime(true) >= $deadline)
                    return new Page($slots, BookingSelection::timestamp($start));

                $batch_size = min($batch_limit, $remaining);
                $batch = $adapter->searchBatch($start, $covered, $batch_size + 1);
                $more = count($batch) > $batch_size;
                if ($more) array_pop($batch);
                $candidates = [];
                foreach ($batch as $session)
                {
                    $instant = DateTimeImmutable::createFromMutable($session->getStart());
                    if ($session->getEnd()->getTimestamp() <= time() || ($independent && $instant->getTimestamp() <= time())
                        || !$search->fits(BookingSelection::end($instant, $session, $option), $end)) continue;

                    $candidates[] = $session;
                }

                if (!$engine->primeSearchBatch($offering, $option, $candidates))
                {
                    if (count($candidates) === 1)
                    {
                        $pending = DateTimeImmutable::createFromMutable($candidates[0]->getStart());
                        return new Page($slots, BookingSelection::timestamp($pending));
                    }

                    $batch_limit = intdiv($batch_size, 2);
                    continue;
                }

                $remaining -= count($batch);
                foreach ($candidates as $session)
                {
                    $instant = DateTimeImmutable::createFromMutable($session->getStart());
                    if ($instant < $start) continue;
                    if (count($slots) >= $limit || microtime(true) >= $deadline)
                        return new Page($slots, BookingSelection::timestamp($instant));

                    $instant = $instant->setTimezone($utc);
                    $start = $instant->modify('+1 second');
                    $key = $instant->format('Y-m-d H:i:s');
                    if ($resource_id !== null && $engine->availableCapacity($offering, $option, [$key], 0, $resource_id)
                        < ($option->usesResourceCapacity() ? $slot_quantity : 1)) continue;
                    if (!$this->sessionIsBookable($session, $option, $key, $engine, $appointments, $slot_quantity)) continue;

                    $slot = $this->slot($offering, $option, $session, $engine, $public, $quantity, $resource_id, $maximum, $independent);
                    if ($slot === null) continue;
                    unset($slot['option_id']);
                    $slots[] = $slot;
                }

                $start = $covered;
                if ($more)
                {
                    $last = end($batch);
                    $start = DateTimeImmutable::createFromMutable($last->getStart())->setTimezone($utc)->modify('+1 second');
                }
            }
        }

        return new Page($slots, null);
    }

    /**
     * Check existing schedule data, with one candidate and time budget for the entire offering.
     * @param OfferingOption[] $options
     * @return array<int, string>
     */
    public function appointmentReadiness(Offering $offering, array $options): array
    {
        if (!$options) return [];
        $deadline = microtime(true) + self::SEARCH_SECONDS;
        $remaining = self::SEARCH_CANDIDATE_LIMIT;
        $utc = new DateTimeZone('UTC');
        $position = new DateTimeImmutable('now', $utc);
        $until = new DateTimeImmutable('9999-12-31', $utc);
        $adapter = SessionAdapter::get($offering);
        $independent = Appointments::enabled($offering, $offering->getBookingMethod());
        $configured = AvailabilityEngine::configurationSnapshot();
        $live = AvailabilityEngine::snapshot();
        $available = $potential = $unread = $checks = [];
        foreach ($options as $option)
        {
            $id = $option->id();
            $available[$id] = false;
            $checks[$id] = $independent ? [
                $this->availabilityAppointments($offering, $id, null, $configured),
                $this->availabilityAppointments($offering, $id, null, $live),
            ] : [null, null];
        }

        $complete = false;
        while (in_array(false, $available, true) && $remaining && microtime(true) < $deadline)
        {
            $batch = $adapter->searchBatch($position, $until, self::SEARCH_BATCH_SIZE + 1, true);
            $more = count($batch) > self::SEARCH_BATCH_SIZE;
            if ($more) array_pop($batch);
            foreach ($batch as $session)
            {
                $start = DateTimeImmutable::createFromMutable($session->getStart())->setTimezone($utc);
                if ($start->getTimestamp() <= time() || $session->getEnd()->getTimestamp() <= time()) continue;
                $key = $start->format('Y-m-d H:i:s');
                foreach ($options as $option)
                {
                    $id = $option->id();
                    if ($available[$id]) continue;
                    if (!$remaining || microtime(true) >= $deadline) break 3;
                    --$remaining;
                    $quantity = $independent ? 1 : max(1, $option->minToBuy());
                    [$configuredAppointments, $liveAppointments] = $checks[$id];
                    if (!$configured->primeSearchBatch($offering, $option, [$session])
                        || !$this->sessionIsBookable($session, $option, $key, $configured, $configuredAppointments, $quantity)) continue;

                    $potential[$id] = true;
                    if (!$live->primeSearchBatch($offering, $option, [$session])) $unread[$id] = true;
                    else $available[$id] = $this->sessionIsBookable($session, $option, $key, $live, $liveAppointments, $quantity);
                }
            }

            if (!$more) { $complete = true;
break; }

            $position = DateTimeImmutable::createFromMutable(end($batch)->getStart())->setTimezone($utc)->modify('+1 second');
        }

        // Legacy recurrence can have future starts that have not been generated yet.
        $complete = $complete && ($offering->meta_get('daytidy_freq', RepeatTypes::CUSTOM) === RepeatTypes::CUSTOM
            || !$offering->meta_get('daytidy_recurrence_rule', '') || $offering->meta_get(IntradaySchedule::META, null) !== null);
        $issues = [];
        foreach ($available as $id => $found)
        {
            if ($found) continue;
            if (!$complete || !empty($unread[$id])) $issues[$id] = 'availability_check_incomplete';
            else $issues[$id] = isset($potential[$id]) ? 'availability_temporarily_unavailable' : 'appointment_availability_impossible';
        }

        return $issues;
    }

    private function sessionIsBookable(Session $session, OfferingOption $option, string $key, AvailabilityEngine $engine,
        ?Appointments $appointments, int $quantity): bool
    {
        $option->setSessions([$key])->setAvailabilityEngine($engine);
        return $appointments ? $appointments->sessionSuggestion($session, $option->id() . '_1') !== null
            : $option->isAvailable($quantity);
    }

    private function requireAvailabilityMethod(string $method): void
    {
        if (!in_array($method, BookingMethods::types(), true)
            || !in_array($method, [BookingMethods::OPTION_SESSION, BookingMethods::SESSION_OPTION, BookingMethods::DATE_TIME_OPTION], true))
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
    }

    private function availabilityAppointments(Offering $offering, int $option_id, ?int $resource_id, AvailabilityEngine $engine): Appointments
    {
        // The storefront tests a candidate time for one appointment in separate mode.
        $draft = (new Draft())->setOffering($offering)->setBookingMethod($offering->getBookingMethod())
            ->enableAppointments()->setOptions([$option_id => 1])->setAppointments([
                $option_id . '_1' => ['option_id' => $option_id, 'start' => '', 'preferred_resource_id' => $resource_id ?? 0],
            ]);

        return new Appointments($draft, $engine);
    }

    /**
     * @param array<int, array{resource_id: int, label: string}> $public
     * @return array<string, mixed>|null
     */
    private function slot(
        Offering $offering, OfferingOption $option, Session $session, AvailabilityEngine $engine, array $public,
        int $quantity, ?int $resource_id, int $maximum, bool $independent
    ): ?array
    {
        $start = DateTimeImmutable::createFromMutable($session->getStart());
        $session_key = $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $option->setSessions([$session_key])->setAvailabilityEngine($engine);
        if (!$independent && $quantity < $option->minAllowed()) return null;

        $available = min($option->remaining(), $independent ? $maximum : $option->maxToBuy());
        if ($resource_id !== null && $option->usesResourceCapacity())
            $available = min($available, $engine->availableCapacity($offering, $option, [$session_key], 0, $resource_id));

        $slot_quantity = $independent ? 1 : $quantity;
        if ($available < $slot_quantity) return null;

        $slot = [
            'option_id' => $option->id(),
            'starts_at' => BookingSelection::timestamp($start),
            'ends_at' => BookingSelection::timestamp(BookingSelection::end($start, $session, $option)),
            'available_quantity' => $available,
        ];
        if ($option->requiresResource() && $option->resourceSelectionMode() === ResourceSelectionModes::CUSTOMER)
        {
            $ids = array_values(array_intersect(
                $engine->availableResourceIds($offering, $option, $session_key, $option->usesResourceCapacity() ? $slot_quantity : 1),
                $resource_id === null ? array_keys($public) : [$resource_id]
            ));
            if (!$ids) return null;
            $slot['resource_ids'] = $ids;
        }

        return $slot;
    }

    /** @return array<string, Gateway> */
    public function bookingGateways(): array
    {
        $gateways = Gateways::enabled();
        if (apply_filters('DayTidy/F__DayTidy/Booking/Form/Steps__cartGatewayActive/active', false))
        {
            $gateways = array_filter($gateways, static fn(Gateway $gateway): bool =>
                $gateway->key() === Gateways::FREE || $gateway->type() === PaymentGateway::CART_INTEGRATED);
        }

        return $gateways;
    }

    /** @return array{type: string, url: string} */
    public function browserHandoff(Offering $offering): array
    {
        $url = set_url_scheme((string) get_permalink($offering->id()), 'https');
        $target = wp_parse_url($url);
        $site = wp_parse_url(set_url_scheme(home_url('/'), 'https'));
        if (($target['scheme'] ?? '') !== 'https' || empty($target['host'])
            || strcasecmp($target['host'], $site['host'] ?? '') !== 0 || ($target['port'] ?? 443) !== ($site['port'] ?? 443)
            || isset($target['user']) || isset($target['pass']))
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);

        return ['type' => 'browser_required', 'url' => $url];
    }

    /** @return array{offering_id: int, title: string, url: string, timezone: string} */
    private function summary(Offering $offering): array
    {
        $id = $offering->id();

        return [
            'offering_id' => $id,
            'title' => wp_html_excerpt(get_the_title($id), 500),
            'url' => (string) get_permalink($id),
            'timezone' => $offering->getTimeZone()->getName(),
        ];
    }
}
