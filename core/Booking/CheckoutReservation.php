<?php
namespace DayTidy\Booking;

use DayTidy\Modules\Notifications\Dispatcher;
use DayTidy\Modules\Notifications\ReminderScheduler;
use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Data\Gateways;
use DayTidy\Db;
use DayTidy\Data\PaymentStatus;
use DayTidy\Data\BookingStatus;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Payment\Result;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Posts\Booking as BookingPost;
use Throwable;
use WP_Post;

/** Hold capacity before an external gateway captures payment. */
class CheckoutReservation
{
    private const EXPIRY_ACTION = 'daytidy-appointment-checkout-expire';
    private const EXPIRES = 'daytidy_appointment_checkout_expires';
    private const AGENT = 'daytidy_agent_checkout';
    private const PAYMENT = 'daytidy_appointment_checkout_payment';

    public function init(): void
    {
        add_action(self::EXPIRY_ACTION, [$this, 'expire']);
        add_action('DayTidy/C__HourlySchedule', [$this, 'sweepAgent']);
        add_action('DayTidy/A__DayTidy/Booking/Booking__paid/after', [$this, 'settled']);
        add_action('DayTidy/A__DayTidy/Booking/Booking__cancel/after', [$this, 'cancelled']);
        add_filter('DayTidy/F__DayTidy/Booking/Cancellation__can_cancel/allowed', [$this, 'canCancel'], 10, 2);
        add_filter('pre_trash_post', [$this, 'protectDelegatedBooking'], 10, 2);
        add_filter('pre_delete_post', [$this, 'protectDelegatedBooking'], 10, 2);
    }

    /**
     * @param bool|WP_Post|null $decision
     * @return bool|WP_Post|null
     */
    public function protectDelegatedBooking($decision, WP_Post $post)
    {
        return self::delegatedInFlight($post->ID) ? false : $decision;
    }

    public static function delegatedInFlight(int $id): bool
    {
        return isset(self::agent($id)['delegated']) && self::hasCheckoutHold($id);
    }

    public function canCancel(bool $allowed, int $id): bool
    {
        return $allowed && !self::blocksCustomerCancellation($id);
    }

    public static function blocksCustomerCancellation(int $id): bool
    {
        return self::hasCheckoutHold($id) && (bool) self::agent($id);
    }

    /** @return array<string, mixed> */
    public static function agent(int $id): array
    {
        $data = $id > 0 ? get_post_meta($id, self::AGENT, true) : [];
        return is_array($data) ? $data : [];
    }

    /** @param array<string, mixed> $context */
    public function initializeAgent(int $id, array $context): void
    {
        $data = array_intersect_key($context, array_flip(['source', 'operation_id', 'client_id', 'principal_id', 'user_id', 'request_id']));
        $now = time();
        $sessions = (new BookingEntity($id))->getData()->getAllSessions();
        $expires = $sessions ? $now + 20 * MINUTE_IN_SECONDS : $now;
        foreach ($sessions as $session)
        {
            $start = strtotime($session . ' UTC');
            $expires = min($expires, $start === false ? $now : $start);
        }

        if (!empty($context['delegated']))
        {
            $data['delegated'] = $context['delegated'] + ['status' => 'authorized'];
            $expires = min($expires, $data['delegated']['authorization_expires']);
        }

        if ($expires <= $now) throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE);
        if (!add_post_meta($id, self::AGENT, $data, true)
            || !add_post_meta($id, self::EXPIRES, $expires, true))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    /** @param array<string, mixed> $change */
    public function updateDelegated(int $id, array $change): void
    {
        $data = self::agent($id);
        if (empty($data['delegated'])) throw new ServiceError(ServiceError::INVALID_STATE);
        $updated = $change + $data['delegated'];
        if ($updated === $data['delegated']) return;
        $data['delegated'] = $updated;
        $this->saveAgent($id, $data);
    }

    public function scheduleAgent(int $id, int $delay = 0): void
    {
        $expires = $delay ? time() + $delay : (int) get_post_meta($id, self::EXPIRES, true);
        if ($expires && !wp_next_scheduled(self::EXPIRY_ACTION, [$id]))
            wp_schedule_single_event($expires, self::EXPIRY_ACTION, [$id]);
    }

    public function sweepAgent(): void
    {
        $ids = get_posts(['post_type' => BookingPost::PT, 'post_status' => 'publish', 'fields' => 'ids',
            'numberposts' => 100, 'meta_query' => [
                ['key' => self::AGENT, 'compare' => 'EXISTS'],
                ['key' => self::EXPIRES, 'value' => time(), 'type' => 'NUMERIC', 'compare' => '<='],
            ]]);
        foreach ($ids as $id) $this->scheduleAgent((int) $id, 1);
    }

    public static function hasActiveHoldForOffering(Db $db, int $offering, bool $locked): bool
    {
        $suffix = $locked ? ' FOR UPDATE' : '';
        $booking = $db->getVar($db->prepare(
            "SELECT l.booking_post_id FROM #__daytidy_booking_lines l INNER JOIN #__postmeta m
             ON m.post_id=l.booking_post_id AND m.meta_key=%s
             WHERE l.offering_id=%d AND m.meta_value > UNIX_TIMESTAMP() LIMIT 1{$suffix}", self::EXPIRES, $offering
        ));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return (bool) $booking;
    }

    public static function hasActiveCouponHold(Db $db, ?string $code = null): bool
    {
        $filter = $code === null ? "c.meta_value<>''" : 'c.meta_value=%s';
        $parameters = [self::EXPIRES, BookingPost::PT];
        if ($code !== null) $parameters[] = $code;
        $parameters[] = BookingPost::PENDING_REGISTRATION;
        $booking = $db->getVar($db->prepare(
            "SELECT p.ID FROM #__posts p INNER JOIN #__postmeta c
             ON c.post_id=p.ID AND c.meta_key='daytidy_coupon'
             LEFT JOIN #__postmeta m ON m.post_id=p.ID AND m.meta_key=%s
             WHERE p.post_type=%s AND {$filter}
             AND (m.meta_value>UNIX_TIMESTAMP() OR EXISTS (
                 SELECT 1 FROM #__daytidy_booking_lines l WHERE l.booking_post_id=p.ID
                 AND l.status=%s AND l.hold_until>UNIX_TIMESTAMP() AND l.reserves_capacity=1
             )) LIMIT 1",
            ...$parameters
        ));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return (bool) $booking;
    }

    public static function hasCheckoutHold(int $id): bool
    {
        return (bool) get_post_meta($id, self::EXPIRES, true);
    }

    /** @phpstan-impure Reads the current clock and the persisted reservation state. */
    public function isOpen(int $id): bool
    {
        return (int) get_post_meta($id, self::EXPIRES, true) > time()
            && (new StateService())->status($id, StateService::DIMENSION_BOOKING) === BookingStatus::PENDING;
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function serializeAgent(int $id, callable $work)
    {
        $db = new Db();
        $key = hash('sha256', $db->table('daytidy_agent_operations') . ':checkout:' . $id);
        if ((int) $db->getVar($db->prepare('SELECT GET_LOCK(%s, 5)', $key)) !== 1)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $wpdb = $db->wpdb();
        $reconnect = $wpdb->__get('reconnect_retries');
        try
        {
            // A previous owner may have changed the booking while this request waited for the lock.
            wp_cache_delete($id, 'post_meta');
            if (isset(self::agent($id)['delegated']))
            {
                if (!is_int($reconnect)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
                $wpdb->__set('reconnect_retries', 0);
            }

            return $work();
        }
        finally
        {
            $db->getVar($db->prepare('SELECT RELEASE_LOCK(%s)', $key));
            if (is_int($reconnect)) $wpdb->__set('reconnect_retries', $reconnect);
        }
    }

    public function bindProvider(int $id, string $reference): void
    {
        $data = self::agent($id);
        if (!$data || $reference === '' || ($data['reference'] ?? $reference) !== $reference)
            throw new ServiceError(ServiceError::INVALID_STATE);
        if (isset($data['reference'])) return;
        $transaction = (new BookingEntity($id))->getTransaction()->setGatewayRefId($reference);
        if ((string) $transaction !== get_post_meta($id, 'daytidy_transaction', true)
            && !update_post_meta($id, 'daytidy_transaction', wp_slash((string) $transaction)))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if ($reference !== get_post_meta($id, 'daytidy_gateway_ref_id', true)
            && !update_post_meta($id, 'daytidy_gateway_ref_id', $reference))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $data['reference'] = $reference;
        $this->saveAgent($id, $data);
    }

    /** @param array<string, mixed> $data */
    private function saveAgent(int $id, array $data): void
    {
        if (!update_post_meta($id, self::AGENT, $data)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    /** @return array<string, mixed> */
    public static function attribution(int $id): array
    {
        return array_intersect_key(self::agent($id), array_flip(['source', 'operation_id', 'client_id', 'principal_id', 'user_id', 'request_id']));
    }

    private function paymentKey(Transaction $transaction): string
    {
        return $transaction->getGateway()->key() . ':' . $transaction->getGatewayRefId();
    }

    public function reserve(Draft $draft, Transaction $transaction): Result
    {
        if (!$draft->usesAppointments()) return Result::success();
        $locks = new CapacityLocks();
        if (!$locks->acquire($draft)) return Result::failure(__('Appointments are being reserved by another customer. Please choose available times.', 'daytidy'));
        try
        {
            $payment = $this->paymentKey($transaction);
            foreach ($this->bookings($draft) as $id)
            {
                if (!(int) get_post_meta($id, self::EXPIRES, true)) continue;
                if (self::agent($id)) return Result::failure(__('This reference belongs to an agent checkout.', 'daytidy'));
                if ($this->matchesReservation($id, $draft, $payment))
                {
                    $draft->setAvailabilityExcludedBookingId($id);
                    $errors = (new Appointments($draft))->errors(true);
                    [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($draft);
                    if (!$coupon_valid) $errors[] = $coupon_message;
                    $draft->setAvailabilityExcludedBookingId(0);
                    if (!$errors) return Result::success('', ['id' => $id]);
                    $this->release($id);
                    return Result::failure(implode(' ', $errors));
                }

                $this->release($id);
            }

            $draft->setAvailabilityExcludedBookingId(0);
            [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($draft);
            if (!$coupon_valid) return Result::failure($coupon_message);
            $booking = new Booking(Config::general());
            $id = $booking->add($draft, $transaction, [
                'source' => 'appointment_checkout', 'send_notifications' => false,
                'schedule_reminders' => false, 'suppress_auto_statuses' => true,
                'preserve_resource_assignments' => true,
            ]);
            if (!$id) return Result::failure($booking->lastError());
            // WooCommerce owns the lifetime of a pending order.
            $expires = $transaction->getGateway()->key() === 'woo-cart' ? PHP_INT_MAX : time() + 20 * MINUTE_IN_SECONDS;
            update_post_meta($id, self::EXPIRES, $expires);
            update_post_meta($id, self::PAYMENT, $payment);
            if ($expires !== PHP_INT_MAX) wp_schedule_single_event($expires, self::EXPIRY_ACTION, [$id]);
            return Result::success('', ['id' => $id]);
        }
        finally { $locks->release(); }
    }

    public function excludeOwnReservation(Draft $draft): void
    {
        if (!$draft->usesAppointments()) return;
        foreach ($this->bookings($draft) as $id)
        {
            if (!self::agent($id) && (int) get_post_meta($id, self::EXPIRES, true) > time())
            {
                $draft->setAvailabilityExcludedBookingId($id);
                return;
            }
        }
    }

    public function hasMatchingReservation(Draft $draft, string $gateway, string $reference): bool
    {
        foreach ($this->bookings($draft) as $id)
            if ($this->matchesReservation($id, $draft, $gateway . ':' . $reference)) return true;

        return false;
    }

    private function matchesReservation(int $id, Draft $draft, string $payment): bool
    {
        if (get_post_meta($id, self::PAYMENT, true) !== $payment
            || (int) get_post_meta($id, self::EXPIRES, true) <= time()) return false;

        $saved = (new BookingEntity($id))->getData();
        return $saved->getAppointments() === $draft->getAppointments() && $saved->getOptions() === $draft->getOptions();
    }

    /** A late callback must never attach a payment to a replacement schedule. */
    public function paymentAllowed(Draft $draft, string $gateway, string $reference): bool
    {
        $id = (new Booking(Config::general()))->refToId($draft->getId());
        if (self::agent($id) || DepositPayments::terms($id)) return false;

        if (!$draft->usesAppointments()) return true;
        $ids = get_posts(['post_type' => BookingPost::PT, 'post_status' => 'any', 'fields' => 'ids',
            'numberposts' => -1, 'meta_key' => self::PAYMENT, 'meta_value' => $gateway . ':' . $reference]);
        foreach ($ids as $id)
        {
            $saved = (new BookingEntity($id))->getData();
            if ($saved->getId() !== $draft->getId()) continue;
            $state = new StateService();
            if (in_array($state->status($id, StateService::DIMENSION_PAYMENT), [PaymentStatus::PAID, PaymentStatus::REFUNDED, PaymentStatus::PARTIALLY_REFUNDED], true)) return true;
            if (BookingStatus::reservesCapacity($state->status($id, StateService::DIMENSION_BOOKING))
                && (int) get_post_meta($id, self::EXPIRES, true) > time()
                && get_post_meta($id, 'daytidy_ref', true) === $draft->getId()) return true;
        }

        return false;
    }

    public function releaseDraft(Draft $draft): void
    {
        if (!$draft->usesAppointments()) return;
        foreach ($this->bookings($draft) as $id)
            if (!self::agent($id) && !DepositPayments::terms($id) && (int) get_post_meta($id, self::EXPIRES, true)) $this->release($id);
    }

    public function releasePayment(string $gateway, string $reference): void
    {
        $ids = get_posts(['post_type' => BookingPost::PT, 'post_status' => 'any', 'fields' => 'ids',
            'numberposts' => -1, 'meta_key' => self::PAYMENT, 'meta_value' => $gateway . ':' . $reference]);
        foreach ($ids as $id) $this->release($id);
    }

    /** @return int[] */
    private function bookings(Draft $draft): array
    {
        return get_posts(['post_type' => BookingPost::PT, 'post_status' => 'any', 'fields' => 'ids',
            'numberposts' => -1, 'meta_key' => 'daytidy_ref', 'meta_value' => $draft->getId()]);
    }

    public function release(int $id): void
    {
        if (!(int) get_post_meta($id, self::EXPIRES, true)) return;

        if (isset(self::agent($id)['delegated']))
        {
            (new Booking(Config::general()))->settleDelegated($id, PaymentStatus::FAILED, 'payment_expired');
            return;
        }

        $draft = (new BookingEntity($id))->getData();
        $locks = new CapacityLocks();
        if (!$locks->acquire($draft, 5, true)) return;
        try
        {
            if (self::agent($id)) wp_cache_delete($id, 'post_meta');
            if (!(int) get_post_meta($id, self::EXPIRES, true)) return;
            if ((new StateService())->status($id, StateService::DIMENSION_PAYMENT) === PaymentStatus::PAID) return;
            $state = (new StateService())->status($id, StateService::DIMENSION_BOOKING);
            $attribution = self::attribution($id);
            $context = $attribution + ['source' => 'appointment_checkout', 'send_notifications' => false];
            if (BookingStatus::reservesCapacity($state) && !(new Booking(Config::general()))->expire($id, $context)) return;
            if (!$attribution && !DepositPayments::terms($id)) delete_post_meta($id, 'daytidy_ref');
            delete_post_meta($id, self::EXPIRES);
            delete_post_meta($id, 'daytidy_coupon');
            wp_clear_scheduled_hook(self::EXPIRY_ACTION, [$id]);
        }
        finally { $locks->release(); }
    }

    /** A gateway proved no payment could be made on this reservation. */
    public function cancelled(int $id): void
    {
        if (self::agent($id)) $this->expire($id);
        else if (DepositPayments::terms($id))
        {
            if (self::hasCheckoutHold($id)) $this->release($id);
            if (DepositPayments::hasPending($id)) (new DepositPayments())->schedule($id);
        }
        else if ((int) get_post_meta($id, self::EXPIRES, true)) $this->release($id);
    }

    public function expire(int $id): void
    {
        $expires = (int) get_post_meta($id, self::EXPIRES, true);
        if (!$expires)
        {
            if (in_array(self::agent($id)['delegated']['effects'] ?? '', ['pending', 'dispatching'], true))
                $this->serializeAgent($id, static function () use ($id): void
                {
                    (new Booking(Config::general()))->deliverDelegatedEffects($id);
                });
            return;
        }

        if ($expires > time()) return;
        if (!self::agent($id))
        {
            if (DepositPayments::terms($id))
            {
                (new DepositPayments())->expire($id);
                return;
            }
            $this->release($id);
            return;
        }

        try
        {
            $this->serializeAgent($id, function () use ($id): void
            {
                $payment = self::agent($id)['delegated'] ?? [];
                if (!(int) get_post_meta($id, self::EXPIRES, true)) return;
                if (!$payment || $payment['status'] === 'authorized') $this->release($id);
                else do_action('DayTidy/AgentAccess/delegated_reconcile', $id, true);
            });
        }
        catch (Throwable $error) { /* Provider or storage failure leaves the reservation for reconciliation. */ }
        finally
        {
            if ((int) get_post_meta($id, self::EXPIRES, true)) $this->scheduleAgent($id, 5 * MINUTE_IN_SECONDS);
        }
    }

    public function closeDelegatedHold(int $id): void
    {
        if (self::hasCheckoutHold($id) && !delete_post_meta($id, self::EXPIRES))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    public static function initializeInstallment(int $id): void
    {
        $expires = time() + 35 * MINUTE_IN_SECONDS;
        if (!add_post_meta($id, self::EXPIRES, $expires, true))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    public static function scheduleInstallmentExpiry(int $id): void
    {
        $expires = (int) get_post_meta($id, self::EXPIRES, true);
        if ($expires && !wp_next_scheduled(self::EXPIRY_ACTION, [$id]))
            wp_schedule_single_event($expires, self::EXPIRY_ACTION, [$id]);
    }

    /** @return callable(): void Creation and confirmation effects for the committed deposit. */
    public function settleInstallment(int $id): callable
    {
        if (!delete_post_meta($id, self::EXPIRES))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        return function () use ($id): void
        {
            $this->deliverSettlement($id);
        };
    }

    public function settled(int $id): void
    {
        if (!(int) get_post_meta($id, self::EXPIRES, true)) return;
        delete_post_meta($id, self::EXPIRES);
        $this->deliverSettlement($id);
    }

    private function deliverSettlement(int $id): void
    {
        wp_clear_scheduled_hook(self::EXPIRY_ACTION, [$id]);
        $attribution = self::attribution($id);
        $context = $attribution + ['source' => 'appointment_checkout'];
        (new Dispatcher())->created($id, $context);
        $entity = new BookingEntity($id);
        $booking = new Booking(Config::general());
        $offering = $entity->offering();
        if ($offering && $booking->canAutoConfirm($offering, $entity->getTransaction()))
        {
            // Schedule once after settlement even if confirmation is a no-op.
            $booking->confirm($id, 'auto', $context + ['schedule_reminders' => false]);
        }

        (new ReminderScheduler())->scheduleForBooking($id, $context);
    }
}
