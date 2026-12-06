<?php

namespace DayTidy\Booking;

use DayTidy\Application\ClaimedWrite;
use DayTidy\Application\DurableWrite;
use Closure;
use DayTidy\AgentAccess\GuestPayments;
use DayTidy\AgentAccess\Store;
use WP_User;
use DayTidy\Application\ClaimedBooking;
use DayTidy\Application\DurableBookingEffects;
use DayTidy\Application\GuestBooking;
use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Modules\Notifications\Dispatcher;
use DayTidy\Modules\Notifications\ReminderScheduler;
use Throwable;
use RuntimeException;
use DayTidy\Data\GeneralSettings;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\Gateways;
use DayTidy\Data\PaymentStatus;
use DayTidy\Data\Statuses;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Entities\Offering;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Customer;
use DayTidy\Interfaces\PaymentGateway\Free;
use DayTidy\Interfaces\PaymentGateway\Gateway;
use DayTidy\Interfaces\PaymentGateway\Online;
use DayTidy\Utils;
use DayTidy\Db;
use mysqli;
use Webilia\WP\Formats\DateTime;

class Booking
{
    private GeneralSettings $settings;

    private StateService $states;

    private string $last_error = '';

    private string $last_error_code = '';

    /**
     * @param GeneralSettings $settings
     */
    public function __construct(GeneralSettings $settings)
    {
        $this->settings = $settings;
        $this->states = new StateService();
    }

    /**
     * Add Booking
     *
     * @param Draft $draft
     * @param Transaction $transaction
     * @param mixed[] $context
     * @return int
     */
    public function add(Draft $draft, Transaction $transaction, array $context = []): int
    {
        return $this->addForBrowser($draft, static fn(): Transaction => $transaction, $context);
    }

    public function addForGateway(Draft $draft, Gateway $gateway): int
    {
        return $this->addForBrowser($draft, static fn(): Transaction => Transaction::forDraft($draft, $gateway), []);
    }

    /**
     * @param callable(): Transaction $prepare
     * @param mixed[] $context
     */
    private function addForBrowser(Draft $draft, callable $prepare, array $context): int
    {
        unset($context['guest_booking']);
        try
        {
            unset($context['verified_customer_id']);
            return $this->writeBooking($draft, $prepare, $context);
        }
        catch (ServiceError $error)
        {
            $this->last_error = $error->getMessage() === $error->reason()
                ? esc_html__('Booking could not be completed.', 'daytidy') : $error->getMessage();
            $this->last_error_code = $error->reason();

            return 0;
        }
    }

    /**
     * Internal entry point for an already claimed and verified operation.
     * The preparation and association callbacks run under the same capacity locks.
     *
     * @param callable(): Transaction $prepare
     * @param mixed[] $context
     */
    public function addClaimed(Draft $draft, callable $prepare, ClaimedBooking $operation, array $context): int
    {
        unset($context['allow_conflicts'], $context['preserve_resource_assignments']);
        $context['source'] = 'agent';
        $context['guest_booking'] = $operation instanceof GuestBooking;

        return $this->writeBooking($draft, $prepare, $context, $operation);
    }

    /** Authenticated administrative creation with canonical inventory validation. */
    public function addAdministrativeClaimed(Draft $draft, callable $prepare, DurableWrite $operation): int
    {
        return $this->writeBooking($draft, $prepare, [
            'source' => 'owner_ability', 'user_id' => get_current_user_id(),
            'send_notifications' => true, 'schedule_reminders' => true,
        ], $operation);
    }

    /**
     * @param callable(): Transaction $prepare
     * @param mixed[] $context
     */
    private function writeBooking(Draft $draft, callable $prepare, array $context, ?ClaimedWrite $operation = null): int
    {
        $this->last_error = '';
        $this->last_error_code = '';
        $locks = new CapacityLocks();
        $preserve = !empty($context['allow_conflicts']) || !empty($context['preserve_resource_assignments']);
        $db = new Db();
        $wpdb = $db->wpdb();
        $guest = $operation instanceof GuestBooking ? $operation : null;
        $checkout = $context;
        unset($context['delegated']);
        $registration_lock = null;
        $registration_until = 0;
        $reconnect = null;
        $handle = null;
        $started = false;
        $booking_id = 0;
        $created_user = null;
        $registration_effects = [];
        $defer_registration = static function (Closure $effect) use (&$registration_effects): void
        {
            $registration_effects[] = $effect;
        };
        $effects = [];
        $defer = $operation === null && empty($context['deposit_terms']) ? null : static function (Closure $effect) use (&$effects): void
        {
            $effects[] = $effect;
        };
        try
        {
            if ($guest || $operation instanceof DurableWrite || !empty($context['deposit_terms']))
            {
                $handle = $wpdb->__get('dbh');
                $reconnect = $wpdb->__get('reconnect_retries');
                if (!$handle instanceof mysqli || !is_int($reconnect))
                    throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
                $wpdb->__set('reconnect_retries', 0);
                if ($guest && $guest->registersCustomer())
                {
                    if (!$guest->contactVerified()) throw new ServiceError('verification_required');
                    $key = Customer::guestAccountLockKey($db, $guest->contactEmail());
                    if (!Customer::lockGuestAccount($db, $key, 5)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
                    $registration_lock = $key;
                }
            }

            if (($context['source'] ?? '') === 'owner_ability')
            {
                $email = (string) ($draft->getForm()['_manual_email'] ?? '');
                $key = Customer::guestAccountLockKey($db, $email);
                if (!Customer::lockGuestAccount($db, $key, 5)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
                $registration_lock = $key;
            }

            if (!$locks->acquire($draft, 5, $preserve))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE,
                    esc_html__('The selected resource is being booked by another request. Please try again.', 'daytidy'));
            if (!$draft->hasCurrentOfferingConfiguration()) throw new ServiceError(ServiceError::QUOTE_STALE);
            $transaction = $prepare();
            if (isset($context['deposit_terms']))
            {
                $fresh = DepositPolicy::quote($draft->getOffering(), $draft->getPricing());
                if (DepositPayments::quoteKey($fresh) !== DepositPayments::quoteKey($context['deposit_terms']))
                    throw new ServiceError(ServiceError::QUOTE_STALE);
            }
            $this->validateInventory($draft, $context);
            if ($operation !== null || !empty($context['deposit_terms'])) $this->assertTransactionalStorage($db);
            if ($operation !== null) $operation->assertActive();

            if ($operation instanceof DurableWrite) $operation->beginBusinessWrite();
            $started = $db->query('START TRANSACTION') !== false;
            if (!$started) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if ($operation instanceof DurableWrite) $operation->lockAuthority($db);

            $this->addUnlocked($draft, $transaction, $context, $booking_id, $defer, $defer_registration, $created_user, $guest, $registration_until);
            if ($guest && $registration_until > 0)
                $guest->reserveForRegistration($db, $booking_id, $registration_until);
            else if ($operation !== null && $defer !== null)
            {
                if ($transaction->getGateway() instanceof Online)
                {
                    (new CheckoutReservation())->initializeAgent($booking_id, $checkout);
                    $context['send_notifications'] = false;
                    $context['schedule_reminders'] = false;
                }
                else $this->initializeClaimedStates($booking_id, $draft, $transaction, $context, $defer);
                $operation->associate($db, $booking_id);
            }

            if ($db->query('COMMIT') === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $started = false;
        }
        catch (Throwable $error)
        {
            if ($started)
            {
                if ($handle instanceof mysqli)
                {
                    try { $handle->rollback(); }
                    catch (Throwable $ignored) { /* The durable write marker remains for reconciliation. */ }
                }
                else $db->query('ROLLBACK');
                if ($created_user) clean_user_cache($created_user);
            }

            if ($booking_id) clean_post_cache($booking_id);
            if ($error instanceof ServiceError) throw $error;

            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE,
                esc_html__('Booking could not be completed. Please try again.', 'daytidy'));
        }
        finally
        {
            if ($operation instanceof DurableWrite) $operation->releaseAuthority();
            if ($registration_lock !== null) $db->getVar($db->prepare('SELECT RELEASE_LOCK(%s)', $registration_lock));
            if (is_int($reconnect)) $wpdb->__set('reconnect_retries', $reconnect);
            $locks->release();
        }

        if ($registration_until > 0) return $booking_id;

        if ($operation !== null && CheckoutReservation::agent($booking_id))
            (new CheckoutReservation())->scheduleAgent($booking_id);
        if (!empty($context['deposit_terms']))
        {
            CheckoutReservation::scheduleInstallmentExpiry($booking_id);
            unset($context['deposit_terms']);
        }

        $deliver = static function () use ($registration_effects, $locks, $booking_id, $context, $effects): void
        {
            foreach ($registration_effects as $effect) $locks->afterRelease($effect);

            if (get_post_status($booking_id) !== Statuses::PUBLISH)
            {
                wp_publish_post($booking_id);
                (new Records())->syncPostStatus($booking_id);
            }

            do_action('DayTidy/A__DayTidy/Booking/Booking__add/added', $booking_id, $context);
            foreach ($effects as $effect) $effect();
        };
        if ($operation instanceof DurableWrite) $operation->dispatchEffects($deliver);
        else $deliver();

        if ($operation === null && empty($context['suppress_auto_statuses'])
            && $this->canAutoConfirm($draft->getOffering(), $transaction))
            $this->confirm($booking_id, 'auto', $context);

        return $booking_id;
    }

    public function registrationHold(int $booking_id, string $reference, bool $lock = false): ?BookingEntity
    {
        if ($lock)
        {
            $db = new Db();
            $id = $db->getVar($db->prepare("SELECT ID FROM `#__posts` WHERE ID=%d AND post_type=%s AND post_status=%s AND post_author=0 FOR UPDATE",
                $booking_id, BookingPost::PT, BookingPost::PENDING_REGISTRATION));
            if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if (!$id) return null;
        }

        if (get_post_type($booking_id) !== BookingPost::PT || get_post_status($booking_id) !== BookingPost::PENDING_REGISTRATION
            || get_post_meta($booking_id, 'daytidy_ref', true) !== $reference
            || (int) get_post_meta($booking_id, 'daytidy_public_guest', true) !== 1) return null;

        return new BookingEntity($booking_id);
    }

    /**
     * Complete a verified hold within the operation's transaction and capacity locks.
     * @param array<string, mixed> $context
     * @param callable(Closure): void $defer
     */
    public function completeRegistration(BookingEntity $booking, int $customer, int $until, array $context, callable $defer): void
    {
        $id = $booking->id();
        $draft = $booking->getData();
        $transaction = $booking->getTransaction();
        $online = $transaction->getGateway() instanceof Online;
        if ($online && empty($context['delegated'])) throw new ServiceError(ServiceError::INVALID_STATE);
        if (!update_post_meta($id, 'daytidy_customer_id', $customer))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        if ($online) (new CheckoutReservation())->initializeAgent($id, $context);
        unset($context['delegated']);
        $this->recordPaymentAttempt($id, $transaction, $context, $defer);
        if (!$online) $this->initializeClaimedStates($id, $draft, $transaction, $context, $defer);
        $status = $this->states->status($id, StateService::DIMENSION_BOOKING);
        $expected = $this->expectedRecords($draft);
        if ($expected === 0 || (new Records())->finishRegistration($id, $customer, $status, $until) !== $expected)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        // Publish with the ledger commit. WordPress and DayTidy publish effects run afterward.
        $db = new Db();
        $updated = $db->query($db->prepare(
            "UPDATE `#__posts` SET post_author=%d, post_status=%s WHERE ID=%d AND post_status=%s
                AND post_type=%s AND post_author=0 AND UNIX_TIMESTAMP()<%d",
            $customer, Statuses::PUBLISH, $id, BookingPost::PENDING_REGISTRATION, BookingPost::PT, $until
        ));
        if ($updated !== 1)
            throw new ServiceError($until <= time() ? 'registration_expired' : ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    /**
     * Close an unpublished hold without customer-facing lifecycle effects.
     * @param array<string, mixed> $context
     */
    public function closeRegistration(BookingEntity $booking, string $reason, array $context): void
    {
        $id = $booking->id();
        $state = $reason === 'registration_expired' ? BookingStatus::EXPIRED : BookingStatus::FAILED;
        if (!$this->states->transition($id, StateService::DIMENSION_BOOKING, $state, ['force' => true] + $context, static function (Closure $effect): void {})
            || (new Records())->finishRegistration($id, 0, $state) === false)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        // Keep the reference and closed state for recovery. The rejected form is no longer needed.
        foreach (['daytidy_email', 'daytidy_first_name', 'daytidy_last_name', 'daytidy_form', 'daytidy_participants', 'daytidy_booking', 'daytidy_key'] as $key)
        {
            if (!delete_post_meta($id, $key) && metadata_exists('post', $id, $key))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }

        if ((new Db())->update('posts', ['post_title' => '', 'post_name' => ''], ['ID' => $id]) === false)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    /**
     * @param mixed[] $context
     * @param callable(Closure): void $defer
     */
    private function initializeClaimedStates(int $id, Draft $draft, Transaction $transaction, array $context, callable $defer): void
    {
        $records = new Records();
        if ($this->canAutoConfirm($draft->getOffering(), $transaction))
        {
            $confirmation = $this->modeContext('auto', $context);
            if (!$this->states->transition($id, StateService::DIMENSION_BOOKING, BookingStatus::CONFIRMED, $confirmation, $defer))
                throw new ServiceError(ServiceError::INVALID_STATE);
            if ($records->confirm($id) === false) throw new RuntimeException('Booking status projection failed.');
            $defer(static function () use ($id, $confirmation): void
            {
                do_action('DayTidy/A__DayTidy/Booking/Booking__confirm/after', $id, 'auto', $confirmation);
            });
        }

        $gateway = $transaction->getGateway();
        $payment_context = ['gateway' => $gateway->key()] + $context;
        $paid = $gateway instanceof Free;
        if ($paid)
        {
            if (!$this->states->transition($id, StateService::DIMENSION_PAYMENT, PaymentStatus::PAID, $payment_context, $defer))
                throw new ServiceError(ServiceError::INVALID_STATE);
            if ($records->payment($id, PaymentStatus::PAID) === false) throw new RuntimeException('Payment status projection failed.');
        }

        $defer(static function () use ($id, $paid, $payment_context): void
        {
            do_action($paid ? 'DayTidy/A__DayTidy/Booking/Booking__paid/after' : 'DayTidy/A__DayTidy/Booking/Booking__unpaid/after',
                $id, $payment_context);
        });
    }

    /**
     * Apply an authoritative delegated outcome with the checkout serializer held.
     * Capacity, payment state and the canonical payment history commit together.
     * @param array<string, int> $refunds Stripe refund IDs and settled amounts in cents.
     * @param array<string, mixed> $submission
     */
    public function settleDelegated(int $id, string $payment, string $reason = '', string $event = '', array $refunds = [], array $submission = []): void
    {
        $reservation = new CheckoutReservation();
        $attempt = CheckoutReservation::agent($id);
        if (empty($attempt['delegated'])) throw new ServiceError(ServiceError::INVALID_STATE);
        $entity = new BookingEntity($id);
        $db = new Db();
        $wpdb = $db->wpdb();
        $reconnect = $wpdb->__get('reconnect_retries');
        if (!is_int($reconnect)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $locks = new CapacityLocks($db);
        if (!$locks->acquire($entity->getData(), 5, true)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        $effects = [];
        $defer = static function (Closure $effect) use (&$effects): void { $effects[] = $effect;
};
        $context = CheckoutReservation::attribution($id) + ['source' => 'agent', 'gateway' => Gateways::STRIPE,
            'delegated_settlement' => true, 'reason' => $reason];
        $store = $submission || $payment === PaymentStatus::FAILED ? new Store($db) : null;
        $wpdb->__set('reconnect_retries', 0);
        try
        {
            $this->assertTransactionalStorage($db);
            if ($db->query('START TRANSACTION') === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if ($store) $store->beginExternalTransaction();
            if ($submission && $store)
            {
                GuestPayments::requireAdapter($store, $attempt['delegated']);
                if (!$reservation->isOpen($id)) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
            }

            $before = $this->states->state($id);
            $records = new Records();
            if (!$this->states->transition($id, StateService::DIMENSION_PAYMENT, $payment, $context, $defer)
                || $records->payment($id, $payment) === false)
                throw new ServiceError(ServiceError::INVALID_STATE);

            $confirmation = false;
            if ($payment === PaymentStatus::PAID && $before['payment'] !== PaymentStatus::PAID)
            {
                $offering = $entity->offering();
                if ($before['booking'] === BookingStatus::PENDING && $offering
                    && $this->canAutoConfirm($offering, $entity->getTransaction()))
                {
                    $confirmation = $this->states->transition($id, StateService::DIMENSION_BOOKING,
                        BookingStatus::CONFIRMED, $context, $defer) && $records->confirm($id) !== false;
                    if (!$confirmation) throw new ServiceError(ServiceError::INVALID_STATE);
                }

                $reservation->updateDelegated($id, ['status' => 'paid', 'paid_at' => time(), 'effects' => 'pending', 'auto_confirmed' => $confirmation]);
                $reservation->closeDelegatedHold($id);
            }

            if ($payment === PaymentStatus::FAILED)
            {
                $target = $reason === 'payment_expired' ? BookingStatus::EXPIRED : BookingStatus::FAILED;
                if (!$this->states->transition($id, StateService::DIMENSION_BOOKING, $target, $context, $defer)
                    || ($target === BookingStatus::EXPIRED ? $records->expire($id) : $records->fail($id)) === false)
                    throw new ServiceError(ServiceError::INVALID_STATE);
                $reservation->updateDelegated($id, ['status' => 'failed', 'reason' => $reason]);
                $reservation->closeDelegatedHold($id);
                if (metadata_exists('post', $id, 'daytidy_coupon') && !delete_post_meta($id, 'daytidy_coupon'))
                    throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
                if ($store) GuestPayments::releaseSelection($store, $attempt['operation_id']);
            }

            if ($payment === PaymentStatus::PENDING)
                $reservation->updateDelegated($id, $submission + ['status' => 'processing']);

            $reference = $attempt['reference'] ?? '';
            $refunded = array_sum($refunds);
            if ($refunds && $reference === '') throw new ServiceError(ServiceError::INVALID_STATE);
            if ($reference !== '' && ($before['payment'] !== $payment || $event !== '' || $refunds))
            {
                $ledger = new PaymentTransactionLedger($db);
                foreach ($refunds as $refund => $amount)
                {
                    if (!$ledger->recordStripeRefund($id, $reference, $refund, [
                        'amount' => $amount / 100, 'payment_status' => $payment,
                    ] + $context, $defer))
                        throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
                }

                if ($refunds) $reservation->updateDelegated($id, ['refunded_minor' => $refunded]);
                $type = $event !== '' ? $event : ($refunded > 0 ? 'refund-total-' . $refunded : 'payment-' . $payment);
                $ledgerContext = $context + [
                    'event_type' => 'gateway_callback', 'currency' => $attempt['delegated']['currency'],
                    'payment_idempotency_key' => $ledger->gatewayIdempotencyKey(Gateways::STRIPE, $reference, $type),
                ];
                if ($refunded > 0) $ledgerContext['amount'] = $refunded / 100;
                if (!$ledger->recordGatewayEvent($id, Gateways::STRIPE, $reference, $entity->refId(), $payment, $ledgerContext, $defer))
                    throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            }

            if ($db->query('COMMIT') === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }
        catch (Throwable $error)
        {
            $db->query('ROLLBACK');
            clean_post_cache($id);
            throw $error;
        }
        finally
        {
            if ($store) $store->endExternalTransaction();
            $wpdb->__set('reconnect_retries', $reconnect);
            $locks->release();
        }

        foreach ($effects as $effect) $effect();
        if ($payment === PaymentStatus::PAID) $this->deliverDelegatedEffects($id);
        else if ($payment === PaymentStatus::FAILED && $before['payment'] !== $payment)
            do_action('DayTidy/A__DayTidy/Booking/Booking__payment_failed/after', $id, $context);
    }

    /** The serializer also guards the durable notification dispatch marker. */
    public function deliverDelegatedEffects(int $id): void
    {
        $reservation = new CheckoutReservation();
        $payment = CheckoutReservation::agent($id)['delegated'] ?? [];
        $delivery = $payment['effects'] ?? '';
        if ($delivery === 'dispatching')
        {
            $reservation->updateDelegated($id, ['effects' => 'manual_review']);
            return;
        }

        if ($delivery !== 'pending') return;

        $reservation->updateDelegated($id, ['effects' => 'dispatching']);
        $context = CheckoutReservation::attribution($id) + ['source' => 'agent', 'gateway' => Gateways::STRIPE];
        try
        {
            (new Dispatcher())->created($id, $context);
            do_action('DayTidy/A__DayTidy/Booking/Booking__paid/after', $id, $context);
            if (!empty($payment['auto_confirmed'])) do_action('DayTidy/A__DayTidy/Booking/Booking__confirm/after', $id, 'auto',
                $context + ['schedule_reminders' => false]);
            (new ReminderScheduler())->scheduleForBooking($id, $context);
            $reservation->updateDelegated($id, ['effects' => 'dispatched']);
        }
        catch (Throwable $error)
        {
            $reservation->updateDelegated($id, ['effects' => 'manual_review']);
        }
    }

    private function assertTransactionalStorage(Db $db): void
    {
        $wpdb = $db->wpdb();
        $tables = array_unique([$wpdb->posts, $wpdb->postmeta, $wpdb->users, $wpdb->usermeta,
            $db->table('daytidy_customers'), $db->table('daytidy_booking_lines'), $db->table(SupplementalAllocations::TABLE),
            $db->table(PaymentTransactionLedger::TABLE)]);
        foreach ($tables as $table)
        {
            $engine = $db->getVar($db->prepare(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s',
                $table
            ));
            if (strcasecmp((string) $engine, 'InnoDB') !== 0)
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }
    }

    /** @param mixed[] $context */
    private function validateInventory(Draft $draft, array $context): void
    {
        if (!$draft->usesAppointments())
            foreach ($draft->getOptions() as $id => $quantity)
            {
                $option = $draft->getOffering()->getOptions()->get((int) $id);
                if ($quantity && $option && $option->requiredResourceIds()) throw new ServiceError('inventory_unavailable');
            }

        if ($draft->usesAppointments() || empty($context['allow_conflicts']))
        {
            $conflict = $draft->getResourceConflictMessage();
            if ($conflict) throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE, $conflict);

            $errors = $draft->usesAppointments() ? [] : $draft->getOptionErrors();
            if ($errors) throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE, (string) reset($errors));
        }

        if ($draft->getCoupon() !== '' && ($draft->usesAppointments()
            || (empty($context['allow_conflicts']) && ($context['source'] ?? '') !== 'admin')))
        {
            [$valid, $message] = (new CouponManager())->validateDraft($draft);
            if (!$valid) throw new ServiceError(
                ($context['source'] ?? '') === 'agent' ? ServiceError::QUOTE_STALE : ServiceError::INVALID_ARGUMENT,
                $message
            );
        }
    }

    public function lastError(): string
    {
        return $this->last_error;
    }

    public function lastErrorCode(): string
    {
        return $this->last_error_code;
    }

    /**
     * @param mixed[] $context
     * @param (callable(Closure): void)|null $defer
     * @param callable(Closure): void $defer_registration
     */
    private function addUnlocked(
        Draft $draft,
        Transaction $transaction,
        array $context,
        int &$booking_id,
        ?callable $defer,
        callable $defer_registration,
        ?WP_User &$created_user,
        ?GuestBooking $guest,
        int &$registration_until
    ): void
    {
        /**
         * No Duplicate
         */
        $db = new Db();
        $booking_ids = $db->getResults($db->prepare(
            "SELECT `post_id`
            FROM `#__postmeta`
            WHERE `meta_key` = %s
            AND `meta_value` = %s",
            'daytidy_ref',
            $draft->getId()
        ));

        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        foreach ($booking_ids as $index => $existing)
        {
            $status = get_post_status($existing->post_id);
            if (!$status || $status === Statuses::TRASH) unset($booking_ids[$index]);
        }

        if ($booking_ids) throw new ServiceError(ServiceError::INVALID_STATE);

        /**
         * Booking Config
         */
        $config = $this->settings->module('booking');

        /**
         * Data
         */
        $offering = $draft->getOffering();
        $draft->snapshotBookingFields();
        $form = $draft->getMappedForm(true);
        $registration = $draft->getRegistration();

        $raw_form = $draft->getForm();
        $first_name = $form['first_name']['value'] ?? $raw_form['_manual_first_name'] ?? '';
        $last_name = $form['last_name']['value'] ?? $raw_form['_manual_last_name'] ?? '';
        $email = $form['email']['value'] ?? $raw_form['_manual_email'] ?? '';
        $email = $email ? wp_strip_all_tags((string) $email) : '';

        /**
         * User Registration
         */
        $existing_customer = (int) ($context['verified_customer_id'] ?? 0);
        $customer = [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'username' => $registration['username'] ?? '',
            'password' => $registration['password'] ?? '',
            'wp_registration' => isset($config['registration']) && $config['registration'],
            'form' => $form,
        ];
        if ($guest)
        {
            $register = !empty(Config::module('booking')['registration']);
            if ($register !== $guest->registersCustomer()) throw new ServiceError(ServiceError::QUOTE_STALE);
            $customer_id = 0;
            if ($register)
            {
                if (!$guest->contactVerified()) throw new ServiceError('verification_required');
                if (strcasecmp($email, $guest->contactEmail()) !== 0) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                $customer_id = (int) (Customer::verifiedGuestAccount($db, $email, true)->ID ?? 0);
                if ($customer_id === 0)
                {
                    $registration_until = min(time() + 5 * MINUTE_IN_SECONDS, (int) strtotime($draft->getFirstSession() . ' UTC'));
                    if ($registration_until <= time()) throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE);
                }
            }
        }
        else $customer_id = $existing_customer > 0 ? $existing_customer : Customer::register($customer, $defer_registration, $created_user);

        if (!$guest && $customer_id <= 0)
        {
            throw new ServiceError(ServiceError::INVALID_ARGUMENT,
                esc_html__('Customer account could not be created. Please review the registration details and try again.', 'daytidy'));
        }

        /**
         * Create Booking
         */
        $post = [
            'post_author' => $customer_id,
            'post_type' => BookingPost::PT,
            'post_title' => $email.' - '.trim($first_name .' '.$last_name),
            'post_content' => $draft->getId(),
            'post_date' => wp_date(DateTime::tech(), strtotime($draft->getFirstSession())),
            'post_status' => $registration_until > 0 ? BookingPost::PENDING_REGISTRATION : Statuses::PUBLISH,
        ];
        if ($defer === null) $booking_id = (int) wp_insert_post(wp_slash($post));
        else
        {
            // WordPress schedules future-dated inserts. The claimed booking must
            // be published in the same transaction as its operation snapshot.
            $publish = static function (array $data) use ($post): array
            {
                if ($data['post_type'] === BookingPost::PT && $data['post_status'] === Statuses::FUTURE
                    && $data['post_content'] === $post['post_content']) $data['post_status'] = Statuses::PUBLISH;
                return $data;
            };
            add_filter('wp_insert_post_data', $publish, PHP_INT_MAX);
            try { $booking_id = (int) wp_insert_post(wp_slash($post)); }
            finally { remove_filter('wp_insert_post_data', $publish, PHP_INT_MAX); }
        }

        if (!$booking_id) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if ($guest && ((int) get_post_field('post_author', $booking_id) !== $customer_id
            || get_post_status($booking_id) !== $post['post_status']))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        // Meta Data
        update_post_meta($booking_id, 'daytidy_customer_id', $customer_id);
        if ($guest && (!update_post_meta($booking_id, 'daytidy_public_guest', 1)
            || (string) get_post_meta($booking_id, 'daytidy_customer_id', true) !== (string) $customer_id))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        update_post_meta($booking_id, 'daytidy_email', $email);
        update_post_meta($booking_id, 'daytidy_first_name', $first_name);
        update_post_meta($booking_id, 'daytidy_last_name', $last_name);
        update_post_meta($booking_id, 'daytidy_offering_id', $offering->id());
        update_post_meta($booking_id, 'daytidy_ref', $draft->getId());
        update_post_meta($booking_id, 'daytidy_form', wp_slash($draft->getForm()));
        // A service quote without participant fields needs no expanded placeholder rows.
        $expand_participants = $defer === null || count($draft->getParticipants()) > 0;
        update_post_meta($booking_id, 'daytidy_participants', $expand_participants ? wp_slash($draft->getParticipantRows()) : []);
        update_post_meta($booking_id, 'daytidy_resources', $draft->getResources());
        update_post_meta($booking_id, 'daytidy_coupon', $draft->getCoupon());
        update_post_meta($booking_id, 'daytidy_total', $transaction->getTotal());
        update_post_meta($booking_id, 'daytidy_pricing', $transaction->getPricing());
        update_post_meta($booking_id, 'daytidy_gateway_ref_id', $transaction->getGatewayRefId());
        if (!$this->states->initialize($booking_id, $context))
        {
            throw new ServiceError(ServiceError::INVALID_STATE, $this->states->lastError());
        }

        update_post_meta($booking_id, 'daytidy_session', $draft->getFirstSession());
        update_post_meta($booking_id, 'daytidy_key', md5(time().wp_rand(100000, 999999)));
        update_post_meta($booking_id, 'daytidy_capacity_units', $draft->getTotalSeats());
        update_post_meta($booking_id, 'daytidy_submitted_at', current_time('Y-m-d H:i:s', true));
        update_post_meta($booking_id, 'daytidy_source', sanitize_key((string) ($context['source'] ?? 'frontend')));

        if (!empty($context['allow_conflicts']))
        {
            update_post_meta($booking_id, 'daytidy_manual_override', [
                'user_id' => get_current_user_id(),
                'created_at' => current_time('mysql', true),
                'reason' => sanitize_textarea_field((string) ($context['override_reason'] ?? '')),
                'warnings' => isset($context['warnings']) && is_array($context['warnings'])
                    ? array_map('sanitize_text_field', $context['warnings'])
                    : [],
            ]);
        }

        // Technical Data
        $draft_json = $draft->toJson($expand_participants);
        $transaction_json = (string) $transaction;
        if ($draft_json === '' || $transaction_json === '' || !update_post_meta($booking_id, 'daytidy_booking', wp_slash($draft_json))
            || !update_post_meta($booking_id, 'daytidy_transaction', wp_slash($transaction_json))
            || get_post_meta($booking_id, 'daytidy_ref', true) !== $draft->getId())
            throw new RuntimeException('Booking data could not be persisted.');
        if (!empty($context['deposit_terms']))
        {
            DepositPayments::initialize($booking_id, $context['deposit_terms']);
            CheckoutReservation::initializeInstallment($booking_id);
            unset($context['deposit_terms']);
        }
        if (!$registration_until) $this->recordPaymentAttempt($booking_id, $transaction, $context, $defer);

        $expected = $this->expectedRecords($draft);
        if (!$expected || count((new Records())->insert($booking_id, $draft, $registration_until)) !== $expected)
            throw new RuntimeException('Booking capacity records could not be persisted.');
    }

    private function expectedRecords(Draft $draft): int
    {
        if ($draft->usesAppointments()) return count($draft->getAppointments());

        $expected = 0;
        foreach ($draft->getOptions() as $option_id => $quantity)
            if ($quantity > 0) $expected += count($draft->sessionsForOption($option_id));
        return $expected;
    }

    /**
     * @param array<string, mixed> $context
     * @param (callable(Closure): void)|null $defer
     */
    private function recordPaymentAttempt(int $booking, Transaction $transaction, array $context, ?callable $defer): void
    {
        $attempt = (new PaymentTransactionLedger())->recordAttempt($booking, $transaction, array_merge($context, [
            'payment_status' => PaymentStatus::UNPAID,
        ]), $defer);
        if (!$attempt && $defer !== null) throw new RuntimeException('Booking payment attempt could not be persisted.');
    }

    /**
     * Mark a Booking as Pending
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function pending($id, array $context = [])
    {
        // Convert Ref to ID
        $id = $this->refToId($id);

        // Status
        if (!$this->transitionSucceeded($this->states->markPending($id, $context))) return false;

        // Triggers after booking pending
        do_action('DayTidy/A__DayTidy/Booking/Booking__pending/after', $id, $context);

        return true;
    }

    /**
     * Confirm a Booking
     *
     * @param int|string $id
     * @param string $mode
     * @param mixed[] $context
     * @return bool
     */
    public function confirm($id, string $mode = 'manual', array $context = [])
    {
        // Convert Ref to ID
        $id = $this->refToId($id);

        $context = $this->modeContext($mode, $context);

        // Status
        if (!$this->transitionSucceeded($this->states->confirm($id, $context))) return false;

        // Triggers after booking confirmation
        do_action('DayTidy/A__DayTidy/Booking/Booking__confirm/after', $id, $mode, $context);

        return true;
    }

    /**
     * Reject a Booking
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function decline($id, array $context = [])
    {
        // Convert Ref to ID
        $id = $this->refToId($id);

        // Status
        if (!$this->transitionSucceeded($this->states->decline($id, $context))) return false;

        // Triggers after booking decline
        do_action('DayTidy/A__DayTidy/Booking/Booking__decline/after', $id, $context);

        return true;
    }

    /**
     * Cancel a Booking
     *
     * @param int|string $id
     * @param mixed[] $context
     * @param (callable(Closure): void)|null $defer A transactional caller already holding the cancellation lock.
     * @return bool
     */
    public function cancel($id, array $context = [], ?callable $defer = null)
    {
        $id = $this->refToId($id);
        $cancellation = new Cancellation($this->states);
        try
        {
            $success = $defer === null
                ? $cancellation->withBookingLock(new Db(), $id, fn(): bool => $cancellation->cancel($id, $context))
                : $cancellation->cancel($id, $context, $defer);
        }
        catch (ServiceError $error)
        {
            if ($defer !== null) throw $error;
            $this->last_error = esc_html__('Booking could not be cancelled. Please try again.', 'daytidy');
            return false;
        }

        if (!$success)
        {
            $this->last_error = $cancellation->lastError();

            return false;
        }

        $context = $cancellation->lastContext();

        $after = static function () use ($id, $context): void
        {
            do_action('DayTidy/A__DayTidy/Booking/Booking__cancel/after', $id, $context);
        };
        if ($defer) $defer($after);
        else $after();

        $this->last_error = '';

        return true;
    }

    /**
     * Mark a Booking as Unpaid
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function unpaid($id, array $context = [])
    {
        // Convert Ref to ID
        $id = $this->refToId($id);

        // Status
        if (!$this->transitionSucceeded($this->states->markUnpaid($id, $context))) return false;

        // Triggers after booking unpaid
        do_action('DayTidy/A__DayTidy/Booking/Booking__unpaid/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking payment as Pending
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function paymentPending($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->markPaymentPending($id, $context))) return false;

        do_action('DayTidy/A__DayTidy/Booking/Booking__payment_pending/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking as Paid
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function paid($id, array $context = [])
    {
        // Convert Ref to ID
        $id = $this->refToId($id);

        // Status
        if (!$this->transitionSucceeded($this->states->markPaid($id, $context))) return false;

        // Triggers after booking paid
        do_action('DayTidy/A__DayTidy/Booking/Booking__paid/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking payment as Failed
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function paymentFailed($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->markPaymentFailed($id, $context))) return false;

        do_action('DayTidy/A__DayTidy/Booking/Booking__payment_failed/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking payment as Not Required
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function paymentNotRequired($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->markPaymentNotRequired($id, $context))) return false;

        do_action('DayTidy/A__DayTidy/Booking/Booking__payment_not_required/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking payment as Partially Refunded
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function partiallyRefunded($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->markPartiallyRefunded($id, $context))) return false;

        do_action('DayTidy/A__DayTidy/Booking/Booking__partially_refunded/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking as Completed
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function complete($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->complete($id, $context))) return false;

        do_action('DayTidy/A__DayTidy/Booking/Booking__complete/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking as Failed
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function fail($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->fail($id, $context))) return false;

        (new Records())->fail($id);

        do_action('DayTidy/A__DayTidy/Booking/Booking__fail/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking as Expired
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function expire($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->expire($id, $context))) return false;

        (new Records())->expire($id);

        do_action('DayTidy/A__DayTidy/Booking/Booking__expire/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking as Active
     *
     * @param int|string $id
     * @param mixed[] $context
     * @return bool
     */
    public function activate($id, array $context = [])
    {
        $id = $this->refToId($id);

        if (!$this->transitionSucceeded($this->states->markPending($id, $context))) return false;

        (new Records())->activate($id);

        do_action('DayTidy/A__DayTidy/Booking/Booking__activate/after', $id, $context);

        return true;
    }

    /**
     * Mark a Booking as Refunded
     *
     * @param int|string $id
     * @param mixed[] $args
     * @return mixed[]
     */
    public function refund($id, array $args = []): array
    {
        // Convert Ref to ID
        $id = $this->refToId($id);

        return (new Refund())->perform($id, $args);
    }

    /**
     * Trash a Booking
     *
     * @param int|string $id
     * @return void
     */
    public function trash($id)
    {
        // Convert Ref to ID
        $id = $this->refToId($id);

        // Trash Post
        wp_trash_post($id);

        // Triggers after booking cancel
        do_action('DayTidy/A__DayTidy/Booking/Booking__trash/after', $id);
    }

    /**
     * Convert Ref ID to Booking ID
     *
     * @param int|string $ref
     * @return int
     */
    public function refToId($ref): int
    {
        // It's already an ID
        if (is_numeric($ref)) return $ref;

        // Return ID By Ref
        return Utils::getIdByMeta('daytidy_ref', $ref);
    }

    /**
     * Check whether a booking can automatically mark as confirmed
     *
     * @param Offering $offering
     * @param Transaction $transaction
     * @return bool
     */
    public function canAutoConfirm(Offering $offering, Transaction $transaction): bool
    {
        // Total Amount
        $total = $transaction->getTotal();

        // Paid
        if ($total > 0)
        {
            $auto_confirm = $offering->getBookingAutoConfirm($transaction->getGateway());
            return in_array($auto_confirm, ['paid', 'all', 'on']);
        }

        // Free
        $auto_confirm = $offering->getBookingAutoConfirm();
        return in_array($auto_confirm, ['free', 'all']);
    }

    private function transitionSucceeded(bool $success): bool
    {
        $this->last_error = $success ? '' : $this->states->lastError();

        return $success;
    }

    /**
     * @param mixed[] $context
     * @return mixed[]
     */
    private function modeContext(string $mode, array $context): array
    {
        if (!isset($context['source'])) $context['source'] = $mode;

        return $context;
    }
}
