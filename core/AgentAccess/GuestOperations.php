<?php

namespace DayTidy\AgentAccess;

use Closure;
use DayTidy\Application\BookingCommands;
use DayTidy\Application\OfferingQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Application\Selection;
use DayTidy\Booking\Booking;
use DayTidy\Booking\CapacityLocks;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Id;
use DayTidy\Booking\Records;
use DayTidy\Booking\StateService;
use DayTidy\Config;
use DayTidy\Customer;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\Gateways;
use DayTidy\Data\Statuses;
use DayTidy\Db;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Interfaces\PaymentGateway\Free;
use DayTidy\Interfaces\PaymentGateway\Offline;
use DayTidy\Modules\Notifications\GuestVerificationEmail;
use DayTidy\Modules\Notifications\Registry;
use DayTidy\Payment\VerifiedGuestPayment;
use DayTidy\Posts\Booking as BookingPost;
use stdClass;
use Throwable;

final class GuestOperations
{
    public const HEADER = 'DayTidy-Guest-Token';
    public const OPERATION = 'guest.booking.create';
    private const LEASE = 120;
    private const REGISTRATION = 'provisioning';

    private Store $store;
    private QuoteSnapshots $snapshots;
    private BookingCommands $bookings;

    public function __construct(Store $store)
    {
        $this->store = $store;
        $this->snapshots = new QuoteSnapshots($store);
        $this->bookings = new BookingCommands();
    }

    /** @return array<mixed> */
    public function quote(Selection $selection, Activity $activity): array
    {
        $activity->limit('quote');
        GuestSettings::requireEnabled($this->store);
        $quote = $this->bookings->guestQuote($selection);
        $snapshot = $this->snapshots->quoteSnapshot($quote);
        $id = $snapshot['data']['quote_id'];
        $token = Store::id();
        $result = $snapshot['data'];
        $result['verification'] = $result['headless'] && $result['registration'] === 'none'
            && $this->maySkipVerification($quote->selection()) ? 'optional' : 'email';
        $this->store->atomic(function () use ($id, $token, $snapshot, $activity): void
        {
            GuestSettings::requireEnabled($this->store);
            $snapshot['kind'] = 'guest_quote';
            $snapshot['capability'] = $this->capability($token);
            $this->store->put('snapshots', $id, $snapshot, '', $snapshot['expires']);
            $activity->audit('quote_create', 'allowed');
        });
        $result['guest_token'] = $token;

        return $result;
    }

    /** @return array<mixed> */
    public function create(stdClass $input, string $token, string $key, Activity $activity): array
    {
        self::shape($input, ['quote_id', 'email', 'customer_fields', 'participants', 'cancellation_policy_version']);
        $quote_id = $input->quote_id;
        if (!is_string($quote_id) || !preg_match('/^[a-f0-9]{32}$/D', $quote_id))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $key = Canonical::idempotencyKey($key);
        $id = $this->store->digest('guest-operation', $quote_id);
        $hash = $this->store->digest('guest-command', $key . "\0" . Canonical::encode($input));
        $existing = $this->store->get('operations', $id);
        if ($existing)
        {
            $this->authorize($existing, $token);
            $this->assertSame($existing, $hash);
            return $this->execute($existing, $activity);
        }

        GuestSettings::requireEnabled($this->store);
        $snapshot = $this->snapshot($quote_id);
        $this->assertCapability($snapshot, $token);
        if (!$snapshot['data']['headless']) throw new ServiceError($snapshot['data']['next_action']['type']);
        $quote = $this->snapshots->quote($snapshot);
        $selection = $quote->selection();
        $email = $input->email;
        if (!is_string($email) || strlen($email) > 127 || !is_email($email))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        if ($input->cancellation_policy_version !== $snapshot['data']['cancellation_policy']['version_hash'])
            throw new ServiceError(ServiceError::QUOTE_STALE);

        $email = strtolower($email);
        $contact = $this->store->stableDigest('guest-contact', $email);
        $activity->limit('guest_create', ['offering' => (string) $selection->offeringId(), 'address' => $contact]);
        $command = (object) [
            'email' => $email, 'customer_fields' => BookingInput::form($input->customer_fields),
            'participants' => BookingInput::participants($input->participants, $snapshot['data']['participant_rows']),
        ];
        if ($this->bookings->validateGuestQuote($quote, (array) $command->customer_fields, BookingInput::participantArrays($command), $email) !== $snapshot['fields_hash'])
            throw new ServiceError(ServiceError::QUOTE_STALE);

        $requires_code = ($snapshot['data']['registration'] ?? 'none') === 'automatic' || !$this->maySkipVerification($selection);
        $row = $this->store->atomic(function () use (
            $id, $hash, $token, $quote_id, $snapshot, $selection, $command, $contact, $requires_code, $key
        ): array
        {
            $existing = $this->store->get('operations', $id);
            if ($existing)
            {
                $this->authorize($existing, $token);
                $this->assertSame($existing, $hash);
                return $existing;
            }

            GuestSettings::requireEnabled($this->store);
            if ($snapshot['expires'] <= time()) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
            $this->assertCapability($this->snapshot($quote_id), $token);
            $key_id = $this->store->digest('guest-idempotency-key', $key);
            $bound = $this->store->get('limits', $key_id);
            if ($bound && $bound['expires'] > time() && $bound['operation_id'] !== $id)
                throw new ServiceError('idempotency_conflict');
            $until = time() + DAY_IN_SECONDS;
            $this->store->put('limits', $key_id, ['operation_id' => $id, 'expires' => $until], '', $until);

            $items = $selection->items();
            $row = [
                'operation_id' => $id, 'operation' => self::OPERATION, 'capability' => $snapshot['capability'],
                'audience' => $snapshot['audience'], 'quote_id' => $quote_id, 'hash' => $hash,
                'grant_expires' => $snapshot['expires'], 'status_until' => $until,
                'fields_hash' => $snapshot['fields_hash'], 'offering' => $selection->offeringId(),
                'state' => $requires_code ? 'pending_verification' : 'ready', 'verified' => false, 'attempts' => 0,
                'duplicate' => $this->duplicateKey($contact, $selection),
                'slot' => $this->store->stableDigest('guest-unverified-slot', $selection->offeringId() . ':' . $items[0]['session_starts_at']),
                'sealed' => $this->store->seal(['command' => Canonical::encode($command)], $id),
            ];
            if (isset($snapshot['data']['delegated_payment']))
            {
                $row['delegated'] = $snapshot['data']['delegated_payment'] + [
                    'binding' => Store::id(), 'issued' => time(), 'attempt' => Store::id(),
                ];
            }

            $this->save($row);
            return $row;
        });

        return $this->execute($row, $activity);
    }

    /** @return array<mixed> */
    public function resume(string $id, string $token, stdClass $input, Activity $activity): array
    {
        self::shape($input, [], ['verification_code', 'resend_code', 'payment_credential']);
        $row = $this->authorizedRow($id, $token);
        if (property_exists($input, 'payment_credential'))
        {
            if (count((array) $input) !== 1 || !is_string($input->payment_credential)
                || !preg_match('/^spt_[a-zA-Z0-9]{1,128}$/D', $input->payment_credential) || empty($row['delegated']))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            if ($row['state'] === 'pending_verification') throw new ServiceError('verification_required');
            return $this->execute($row, $activity, $input->payment_credential);
        }

        if ($row['state'] === self::REGISTRATION) return $this->provision($row, $activity);
        if (!empty($row['delegated']) && $row['state'] === 'succeeded')
            return $this->execute($row, $activity);
        if (in_array($row['state'], ['succeeded', 'failed', 'recovery_required'], true)) return $this->projection($row);
        GuestSettings::requireEnabled($this->store);
        if ($row['grant_expires'] <= time()) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
        if ($row['state'] !== 'pending_verification') return $this->execute($row, $activity);
        if (($input->resend_code ?? null) === true && !property_exists($input, 'verification_code'))
            return $this->sendCode($row, $activity, true);
        if (count((array) $input) !== 1 || !is_string($input->verification_code ?? null)
            || !preg_match('/^[0-9]{6}$/D', $input->verification_code))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $verified = $this->store->atomic(function () use ($id, $token, $input): ?array
        {
            GuestSettings::requireEnabled($this->store);
            $row = $this->authorizedRow($id, $token);
            if ($row['state'] !== 'pending_verification') return $row;
            if ($row['grant_expires'] <= time()) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
            if ($row['attempts'] >= 5 || empty($row['code_hash'])) return null;
            if (!hash_equals($row['code_hash'], $this->codeHash($id, $input->verification_code)))
            {
                $row['attempts']++;
                $this->save($row);
                return null;
            }

            $row['verified'] = true;
            $row['state'] = 'ready';
            unset($row['code_hash']);
            $this->save($row);
            return $row;
        });

        if ($verified === null) throw new ServiceError('verification_failed');
        return $this->execute($verified, $activity);
    }

    /** @return array<mixed> */
    public function status(string $id, string $token): array
    {
        return $this->projection($this->authorizedRow($id, $token));
    }

    /**
     * @param array<string, mixed> $row
     * @return array<mixed>
     */
    private function sendCode(array $row, Activity $activity, bool $resend = false): array
    {
        $id = $row['operation_id'];
        $code = (string) random_int(100000, 999999);
        $email = $this->command($row)->email;
        $activity->limit('mail', ['address' => $this->store->stableDigest('guest-contact', $email)]);
        $issue = $this->store->atomic(function () use ($id, $code, $resend): bool
        {
            GuestSettings::requireEnabled($this->store);
            $current = $this->row($id);
            if ($current['state'] !== 'pending_verification' || $current['attempts'] >= 5
                || $current['grant_expires'] <= time()) return false;
            if (isset($current['code_sent']) && (!$resend || $current['code_sent'] > time() - MINUTE_IN_SECONDS))
                return false;
            $current['code_sent'] = time();
            $current['code_hash'] = $this->codeHash($id, $code);
            $this->save($current);
            return true;
        });

        if ($issue)
        {
            $sent = GuestVerificationEmail::send(Registry::TRIGGER_GUEST_BOOKING_VERIFICATION_CODE, $email, $code);
            $activity->audit('guest_verification_mail', $sent ? 'allowed' : 'delivery_failed', $row);
        }

        return $this->projection($this->row($id));
    }

    /**
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    private function execute(array $existing, Activity $activity, string $credential = ''): array
    {
        $proof = null;
        $adapter = null;
        if (!empty($existing['delegated']) && $existing['state'] !== 'pending_verification')
        {
            $fingerprint = $existing['delegated']['fingerprint'] ?? '';
            if ($credential !== '' && $fingerprint !== '' && !hash_equals($fingerprint,
                VerifiedGuestPayment::fingerprintFor($existing['delegated']['provider'], $credential)))
                throw new ServiceError('payment_authorization_invalid');
            if ($existing['state'] === 'succeeded')
            {
                $id = $existing['booking_id'];
                $payment = CheckoutReservation::agent($id)['delegated'] ?? [];
                if (($payment['status'] ?? '') !== 'authorized' || $credential === '')
                {
                    if ($payment && ($provider = GuestPayments::adapter())) $provider->reconcile($id);
                    return $this->projection($existing);
                }
            }

            if ($credential === '' && $existing['state'] === 'ready') return $this->projection($existing);
            if ($credential !== '' && in_array($existing['state'], ['ready', 'processing', self::REGISTRATION, 'succeeded'], true))
            {
                GuestSettings::requireEnabled($this->store);
                $adapter = GuestPayments::requireAdapter($this->store, $existing['delegated']);
                $proof = $adapter->verify(GuestPayments::scope($this->store, $existing), $credential);
                if (isset($existing['delegated']['fingerprint'])
                    && !hash_equals($existing['delegated']['fingerprint'], $proof->fingerprint()))
                    throw new ServiceError('payment_authorization_invalid');
            }
        }

        if ($existing['state'] === self::REGISTRATION)
        {
            $this->provision($existing, $activity);
            return $this->charge($this->row($existing['operation_id']), $proof, $credential);
        }

        if ($existing['state'] === 'succeeded' && $proof)
            return $this->charge($existing, $proof, $credential);
        if (!in_array($existing['state'], ['ready', 'processing'], true)) return $this->executionResult($existing, $activity);
        $id = $existing['operation_id'];
        $lease = Store::id();
        $row = $this->store->atomic(function () use ($id, $lease, $proof): array
        {
            $row = $this->row($id);
            if ($row['state'] === 'processing')
            {
                if ($row['lease_until'] > time()) return $row;
                if ($row['write_started'])
                {
                    $row['state'] = 'recovery_required';
                    unset($row['sealed']);
                    $this->save($row);
                    return $row;
                }
            }
            else if ($row['state'] !== 'ready') return $row;

            GuestSettings::requireEnabled($this->store);
            if ($row['grant_expires'] <= time()) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
            if (!empty($row['delegated']))
            {
                if (!$proof || !$row['verified']) return $row;
                $row['delegated']['fingerprint'] = $proof->fingerprint();
                $row['delegated']['authorization_expires'] = $proof->expiresAt();
            }

            $row['draft_reference'] = $row['draft_reference'] ?? Id::generate();
            $row['state'] = 'processing';
            $row['lease'] = $lease;
            $row['lease_until'] = time() + self::LEASE;
            $row['write_started'] = false;
            $this->save($row);
            return $row;
        });

        if ($row['state'] !== 'processing' || $row['lease'] !== $lease) return $this->executionResult($row, $activity);
        try
        {
            $quote = $this->snapshots->quote($this->snapshot($row['quote_id']));
            $this->bookings->create(new GuestBookingClaim($this, $row, $quote, $this->command($row), $activity));
        }
        catch (Throwable $error)
        {
            $reason = $error instanceof ServiceError ? $error->reason() : ServiceError::TEMPORARILY_UNAVAILABLE;
            $this->recordFailure($row, $reason, $activity);
        }

        $result = $this->row($id);
        if ($result['state'] === self::REGISTRATION)
        {
            $this->provision($result, $activity);
            $result = $this->row($id);
        }

        return $proof ? $this->charge($result, $proof, $credential) : $this->executionResult($result, $activity);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function charge(array $row, ?VerifiedGuestPayment $proof, string $credential): array
    {
        if ($row['state'] === 'succeeded' && $proof)
        {
            $adapter = GuestPayments::requireAdapter($this->store, $row['delegated']);
            $adapter->charge($row['booking_id'], $proof, $credential, function () use ($row): void
            {
                $quote = $this->snapshots->quote($this->snapshot($row['quote_id']));
                $this->bookings->validateDelegatedTerms($quote, $row['booking_id'], $row['fields_hash']);
            });
        }

        return $this->projection($row);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<mixed>
     */
    private function executionResult(array $row, Activity $activity): array
    {
        if ($row['state'] === 'pending_verification' && empty($row['code_sent'])
            && $row['grant_expires'] > time() && GuestSettings::enabled($this->store))
            return $this->sendCode($row, $activity);

        return $this->projection($row);
    }

    /**
     * @param array<mixed> $claimed
     * @return array<mixed>
     */
    public function assertClaim(array $claimed): array
    {
        GuestSettings::requireEnabled($this->store);
        $row = $this->row($claimed['operation_id']);
        if ($row['state'] !== 'processing' || $row['lease'] !== $claimed['lease'] || $row['lease_until'] <= time())
            throw new ServiceError('operation_pending');
        if ($row['grant_expires'] <= time()) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
        if (!$row['verified'] && !GuestSettings::allowsUnverified($this->store, $row['offering']))
            throw new ServiceError('verification_required');
        if (!empty($row['delegated']))
        {
            GuestPayments::requireAdapter($this->store, $row['delegated']);
            if (!$row['verified'] || ($row['delegated']['authorization_expires'] ?? 0) <= time())
                throw new ServiceError('payment_authorization_invalid');
        }

        return $row;
    }

    /** @param array<mixed> $claimed */
    public function beginWrite(array $claimed): void
    {
        $this->store->atomic(function () use ($claimed): void
        {
            $row = $this->assertClaim($claimed);
            if ($row['write_started']) throw new ServiceError('operation_pending');
            $row['write_started'] = true;
            $this->save($row);
        });
    }

    /** @param array<mixed> $claimed */
    public function lockAuthority(Db $db, array $claimed): void
    {
        if ($db->wpdb() !== $this->store->database()->wpdb()) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $this->store->beginExternalTransaction();
        $row = $this->assertClaim($claimed);
        $this->claimLimit($row['duplicate'], DAY_IN_SECONDS, 'duplicate_booking', $row['operation_id']);
        if (!empty($row['delegated']))
        {
            $payment = $row['delegated'];
            $fingerprint = $this->store->stableDigest('guest-payment', $payment['fingerprint']);
            $this->claimLimit($fingerprint, DAY_IN_SECONDS, 'payment_authorization_invalid', $row['operation_id']);
        }

        if (!$row['verified']) $this->claimLimit($row['slot'], 10 * MINUTE_IN_SECONDS, 'verification_required', $row['operation_id']);
    }

    private function claimLimit(string $key, int $duration, string $reason, string $operation): void
    {
        $limit = $this->store->get('limits', $key);
        if ($limit && $limit['expires'] > time()) throw new ServiceError($reason);
        $expires = time() + $duration;
        $this->store->put('limits', $key, ['expires' => $expires, 'operation_id' => $operation], '', $expires);
    }

    public function releaseAuthority(): void
    {
        $this->store->endExternalTransaction();
    }

    /** @param array<mixed> $claimed */
    public function associate(Db $db, array $claimed, int $booking, Activity $activity): void
    {
        if ($db->wpdb() !== $this->store->database()->wpdb()) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $row = $this->assertClaim($claimed);
        $this->complete($row, $booking, $activity);
    }

    /** @param array<string, mixed> $claimed */
    public function reserveForRegistration(Db $db, array $claimed, int $booking, int $until, string $email, Activity $activity): void
    {
        if ($db->wpdb() !== $this->store->database()->wpdb()) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $row = $this->assertClaim($claimed);
        if (!$row['verified'] || $until <= time()) throw new ServiceError('registration_expired');
        $row['state'] = self::REGISTRATION;
        $row['booking_id'] = $booking;
        $row['registration_until'] = $until;
        $row['registration_login'] = 'daytidy_' . bin2hex(random_bytes(10));
        $row['registration_lock'] = Customer::guestAccountLockKey($db, $email);
        $row['sealed'] = $this->store->seal(['email' => $email], $row['operation_id']);
        $this->save($row);
        $activity->audit('guest_registration_hold', 'allowed', $row);
    }

    public function expireRegistrations(): void
    {
        $db = $this->store->database();
        $table = $this->store->table('operations');
        $ids = $db->getCol($db->prepare(
            "SELECT record_key FROM $table WHERE site_id=%s AND parent_key=%s AND scrub_at>0 AND scrub_at<=%d
             ORDER BY scrub_at LIMIT 100", $this->store->site(), self::REGISTRATION, time()
        ));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        foreach ($ids as $id)
        {
            try { $this->provision($this->row($id), new Activity($this->store), true); }
            catch (Throwable $error) { /* Retry on the next cleanup. Capacity readers enforce the deadline. */ }
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function provision(array $row, Activity $activity, bool $expiry_only = false): array
    {
        if ($row['state'] !== self::REGISTRATION) return $this->projection($row);
        $id = $row['operation_id'];
        $db = $this->store->database();
        $wpdb = $db->wpdb();
        $reconnect = $wpdb->__get('reconnect_retries');
        if (!is_int($reconnect)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $wpdb->__set('reconnect_retries', 0);
        $lock = $row['registration_lock'];
        $locked = false;
        $deliver = null;
        try
        {
            $connection = $this->store->connectionId();
            $locked = Customer::lockGuestAccount($db, $lock, $expiry_only ? 0 : 5);
            if ($locked)
            {
                $row = $this->row($id);
                if ($row['state'] === self::REGISTRATION && (!$expiry_only || $row['registration_until'] <= time()))
                {
                    $email = '';
                    try { $email = $this->store->open($row['sealed'], $id)['email']; }
                    catch (ServiceError $error)
                    {
                        if ($row['registration_until'] > time()) throw $error;
                        // The hold can still expire after a verification-secret rotation.
                    }

                    $deliver = $this->advanceRegistration($row, $email, $connection, $activity);
                }
            }
        }
        catch (ServiceError $error)
        {
            // A later exact retry can reconcile a lost registration or finalization response.
            if (!in_array($error->reason(), [ServiceError::TEMPORARILY_UNAVAILABLE, 'registration_expired'], true)) throw $error;
        }
        finally
        {
            if ($locked) $db->getVar($db->prepare('SELECT RELEASE_LOCK(%s)', $lock));
            $wpdb->__set('reconnect_retries', $reconnect);
        }

        if ($deliver) $this->dispatchEffects($row, $deliver, $activity);
        return $this->projection($this->row($id));
    }

    /** @param array<string, mixed> $row */
    private function advanceRegistration(array $row, string $email, int $connection, Activity $activity): ?Closure
    {
        $db = $this->store->database();
        $booking = new Booking(Config::general());
        $hold = $booking->registrationHold($row['booking_id'], $row['draft_reference']);
        $reason = $this->registrationFailure($row);
        if ($reason === '' && (!$hold || strcasecmp((string) get_post_meta($hold->id(), 'daytidy_email', true), $email) !== 0))
            $reason = 'registration_booking_unavailable';

        $account = null;
        if ($email !== '' && ($reason === '' || isset($row['registration_hooks'])))
        {
            try { $account = Customer::verifiedGuestAccount($db, $email); }
            catch (ServiceError $error)
            {
                if ($error->reason() === ServiceError::TEMPORARILY_UNAVAILABLE) throw $error;
                if ($reason === '') $reason = $error->reason();
            }
        }

        if (($row['registration_hooks'] ?? '') === 'started')
        {
            $this->setRegistrationHooks($row, 'uncertain', $activity);
            if (!$account && $reason === '') $reason = 'registration_uncertain';
        }

        if (!$account && $reason === '')
        {
            if (isset($row['registration_hooks'])) $reason = 'registration_uncertain';
            else
            {
                $row['registration_mail'] = has_action('register_new_user', 'wp_send_new_user_notifications') !== false;
                $this->setRegistrationHooks($row, 'started', $activity);
                try
                {
                    $id = Customer::registerVerifiedGuest($row['registration_login'], [
                        'email' => $email,
                        'first_name' => (string) get_post_meta($row['booking_id'], 'daytidy_first_name', true),
                        'last_name' => (string) get_post_meta($row['booking_id'], 'daytidy_last_name', true),
                    ]);
                    $this->store->assertConnection($connection);
                }
                catch (Throwable $error)
                {
                    $this->store->assertConnection($connection);
                    $this->setRegistrationHooks($row, 'uncertain', $activity);
                    return null;
                }

                $this->setRegistrationHooks($row, 'completed', $activity);
                try { $account = Customer::verifiedGuestAccount($db, $email); }
                catch (ServiceError $error)
                {
                    if ($error->reason() === ServiceError::TEMPORARILY_UNAVAILABLE) throw $error;
                    $reason = $error->reason();
                }

                if (!$account && $reason === '') $reason = is_wp_error($id) ? 'registration_unavailable' : 'registration_uncertain';
            }
        }

        $owner = (int) ($account->ID ?? 0);
        $created = $account && $account->user_login === $row['registration_login'];
        if ($created && $reason === '')
        {
            $user = get_userdata($owner);
            if (!$user || array_values($user->roles) !== ['subscriber'] || is_super_admin($owner)
                || (is_multisite() && !is_user_member_of_blog($owner)))
                $reason = 'registration_unavailable';
        }

        return $this->finishRegistration($row, $booking, $hold, $owner, $email, $created, $reason, $activity);
    }

    /** @param array<string, mixed> $row */
    private function registrationFailure(array $row): string
    {
        if ($row['registration_until'] <= time()) return 'registration_expired';
        if (!GuestSettings::enabled($this->store)) return ServiceError::FEATURE_UNAVAILABLE;
        if (BookingCommands::guestRegistration() !== 'automatic') return ServiceError::QUOTE_STALE;

        $offerings = new OfferingQueries();
        try { $offerings->published($row['offering']); }
        catch (ServiceError $error)
        {
            if ($error->reason() !== ServiceError::NOT_FOUND) throw $error;
            return ServiceError::QUOTE_STALE;
        }

        $transaction = json_decode((string) get_post_meta($row['booking_id'], 'daytidy_transaction', true), true);
        $gateway = $offerings->bookingGateways()[$transaction['gateway'] ?? ''] ?? null;
        if (!empty($row['delegated']))
        {
            $payment = $row['delegated'];
            if ($row['grant_expires'] <= time() || $payment['authorization_expires'] <= time()) return 'registration_expired';
            $capability = GuestPayments::capability($this->store, $payment['currency'], $payment['amount_minor']);
            return $capability && !array_diff_assoc($capability, $payment) && $gateway && $gateway->key() === Gateways::STRIPE
                ? '' : 'payment_method_unsupported';
        }

        return $gateway instanceof Free || ($gateway instanceof Offline && $gateway->key() === Gateways::ONSITE)
            ? '' : 'payment_method_unsupported';
    }

    /** @param array<string, mixed> $row */
    private function setRegistrationHooks(array &$row, string $status, Activity $activity): void
    {
        $row['registration_hooks'] = $status;
        $this->store->atomic(function () use ($row, $status, $activity): void
        {
            $this->save($row);
            if ($status === 'uncertain') $activity->audit('guest_registration_hooks', 'manual_review', $row, '', (string) $row['booking_id']);
        });
    }

    /** @param array<string, mixed> $row */
    private function finishRegistration(array $row, Booking $booking, ?BookingEntity $hold, int $owner, string $email,
        bool $created, string $reason, Activity $activity): ?Closure
    {
        $database = $this->store->database();
        $locks = new CapacityLocks($database);
        $effects = [];
        $defer = static function (Closure $effect) use (&$effects): void { $effects[] = $effect;
};
        $context = ['source' => 'agent', 'guest_booking' => true, 'operation_id' => $row['operation_id'], 'request_id' => $activity->request(),
            'delegated' => $row['delegated'] ?? []];
        if ($context['delegated']) $context += ['send_notifications' => false, 'schedule_reminders' => false];
        $id = $row['booking_id'];
        try
        {
            if ($reason === '' && (!$hold || !$locks->acquire($hold->getData(), 5, true)))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $success = $this->store->atomic(function () use ($row, $booking, $owner, $email, $created, $reason, $activity, $database, $context, $id, $defer): bool
            {
                $hold = $booking->registrationHold($id, $row['draft_reference'], true);
                if ($reason === '') $reason = $this->registrationFailure($row);
                if ($reason === '' && (!$hold || strcasecmp((string) get_post_meta($id, 'daytidy_email', true), $email) !== 0))
                    $reason = 'registration_booking_unavailable';
                if ($reason === '')
                {
                    try { $account = Customer::verifiedGuestAccount($database, $email, true); }
                    catch (ServiceError $error)
                    {
                        if ($error->reason() === ServiceError::TEMPORARILY_UNAVAILABLE) throw $error;
                        $reason = $error->reason();
                    }

                    if ($reason === '' && (int) ($account->ID ?? 0) !== $owner) $reason = 'registration_unavailable';
                }

                if ($reason === '' && $hold)
                {
                    $booking->completeRegistration($hold, $owner, $row['registration_until'], $context, $defer);
                    $this->complete($row, $id, $activity);
                    return true;
                }

                if ($hold) $booking->closeRegistration($hold, $reason, $context);
                else if ((new Records())->finishRegistration($id, 0, BookingStatus::FAILED) === false)
                    throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

                $row['state'] = 'failed';
                $row['error'] = $reason;
                if ($created) $activity->audit('guest_registration_account', 'manual_review', $row, $reason, (string) $id);
                unset($row['sealed'], $row['registration_login'], $row['registration_mail'], $row['registration_lock']);
                $this->save($row);
                $duplicate = $this->store->get('limits', $row['duplicate']);
                if (($duplicate['operation_id'] ?? '') === $row['operation_id']) $this->store->delete('limits', $row['duplicate']);
                $activity->audit('guest_booking_create', 'denied', $row, $reason);
                return false;
            });
        }
        finally
        {
            clean_post_cache($id);
            $locks->release();
        }

        if (!$success) return null;

        return static function () use ($id, $created, $owner, $row, $effects, $context): void
        {
            if ($context['delegated']) (new CheckoutReservation())->scheduleAgent($id);
            if ($created && !empty($row['registration_mail'])) wp_send_new_user_notifications($owner);
            $post = get_post($id);
            if ($post && $post->post_status === Statuses::PUBLISH)
                wp_transition_post_status(Statuses::PUBLISH, BookingPost::PENDING_REGISTRATION, $post);
            unset($context['delegated']);
            do_action('DayTidy/A__DayTidy/Booking/Booking__add/added', $id, $context);
            foreach ($effects as $effect) $effect();
        };
    }

    /** @param array<string, mixed> $row */
    private function complete(array $row, int $booking, Activity $activity): void
    {
        $row['state'] = 'succeeded';
        $row['booking_id'] = $booking;
        unset($row['sealed'], $row['code_hash'], $row['registration_login'], $row['registration_mail'], $row['registration_lock']);
        $this->save($row);
        $this->store->put('effects', $row['operation_id'], [
            'operation_id' => $row['operation_id'], 'booking_id' => $booking, 'state' => 'pending', 'updated' => time(),
        ], '', 0, null, time() + self::LEASE);
        $activity->audit('guest_booking_create', 'allowed', $row);
    }

    /** @param array<string, mixed> $row */
    public function dispatchEffects(array $row, callable $deliver, Activity $activity): void
    {
        (new OperationLedger($this->store))->effects($row, $deliver, $activity);
    }

    /** @param array<mixed> $claimed */
    private function recordFailure(array $claimed, string $reason, Activity $activity): void
    {
        $this->store->atomic(function () use ($claimed, $reason, $activity): void
        {
            $row = $this->row($claimed['operation_id']);
            if ($row['state'] !== 'processing' || $row['lease'] !== $claimed['lease']) return;
            if ($reason === 'verification_required')
            {
                $row['state'] = 'pending_verification';
                $row['write_started'] = false;
            }
            else if (in_array($reason, [ServiceError::TEMPORARILY_UNAVAILABLE, 'operation_pending'], true))
            {
                if ($row['write_started'])
                {
                    $row['state'] = 'recovery_required';
                    unset($row['sealed']);
                }
                else $row['lease_until'] = time();
            }
            else
            {
                $row['state'] = 'failed';
                $row['error'] = $reason;
                unset($row['sealed'], $row['code_hash']);
            }

            $this->save($row);
            $activity->audit('guest_booking_create', 'denied', $row, $reason);
        });
    }

    /** @param array<string, mixed> $row */
    private function save(array $row): void
    {
        if ($row['state'] === self::REGISTRATION)
        {
            $this->store->put('operations', $row['operation_id'], $row, self::REGISTRATION, 0, null, $row['registration_until']);
            return;
        }

        $scrub = $row['state'] === 'processing' ? ($row['write_started'] ? $row['lease_until'] : $row['grant_expires']) : 0;
        $expires = in_array($row['state'], ['processing', 'recovery_required'], true) ? 0 : $row['status_until'];
        if (in_array($row['state'], ['ready', 'pending_verification'], true)) $scrub = $row['grant_expires'];
        $this->store->put('operations', $row['operation_id'], $row, '', $expires, null, $scrub);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<mixed>
     */
    private function projection(array $row): array
    {
        $state = $row['state'] === self::REGISTRATION ? 'processing' : $row['state'];
        $error = $row['error'] ?? $row['result']['error']['code'] ?? null;
        if (in_array($state, ['ready', 'pending_verification', 'processing'], true)
            && empty($row['write_started']) && $row['grant_expires'] <= time())
        {
            $state = 'failed';
            $error = ServiceError::QUOTE_EXPIRED;
        }

        $result = ['operation_id' => $row['operation_id'], 'state' => $state,
            'booking_status' => null, 'payment_status' => null, 'next_action' => ['type' => 'none']];
        if ($state === 'succeeded')
        {
            $result['reference'] = $row['draft_reference'] ?? $row['operation_id'];
            if (get_post_type($row['booking_id']) === BookingPost::PT)
            {
                $current = (new StateService())->state($row['booking_id']);
                $result['booking_status'] = $current['booking'];
                $result['payment_status'] = $current['payment'];
            }
        }

        if ($state === 'pending_verification') $result['next_action'] = ['type' => 'verify_email'];
        if ($state === 'ready') $result['next_action'] = ['type' => 'retry'];
        if (!empty($row['delegated'])) $result = $this->paymentProjection($row, $result);
        if (in_array($state, ['processing', 'recovery_required'], true))
        {
            $result['next_action'] = ['type' => $state === 'processing' ? 'retry' : 'poll'];
            $result['retry_after'] = 5;
        }

        if ($error !== null) $result['code'] = $error;
        return $result;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function paymentProjection(array $row, array $result): array
    {
        if ($result['state'] === 'ready')
        {
            if (!GuestPayments::capability($this->store, $row['delegated']['currency'], $row['delegated']['amount_minor']))
            {
                $result['state'] = 'failed';
                $result['code'] = 'payment_method_unsupported';
                $result['next_action'] = ['type' => 'none'];
                return $result;
            }

            $result['payment_execution'] = 'authorization_required';
            $result['customer_approval'] = 'awaiting_customer_approval';
            $result['next_action'] = ['type' => 'authorize_payment'];
            $result['payment_request'] = $this->paymentRequest($row);
        }

        if ($result['state'] !== 'succeeded') return $result;

        $payment = CheckoutReservation::agent($row['booking_id'])['delegated'] ?? [];
        $status = $payment['status'] ?? 'uncertain';
        $result['payment_execution'] = $status;
        $result['customer_approval'] = 'verified';
        if (in_array($status, ['paid', 'failed'], true))
        {
            if ($status === 'failed')
            {
                $result['state'] = 'failed';
                $result['code'] = $payment['reason'] ?? 'payment_failed';
            }

            return $result;
        }

        $result['state'] = $status === 'uncertain' ? 'recovery_required' : 'processing';
        $result['next_action'] = ['type' => $status === 'authorized' ? 'submit_payment_credential' : 'retry'];
        $result['retry_after'] = 5;
        return $result;
    }

    public function paymentCredential(string $id, string $token, string $header): string
    {
        $row = $this->authorizedRow($id, $token);
        if (empty($row['delegated']) || !$row['verified']) throw new ServiceError('verification_required');
        return GuestPaymentChallenge::credential($header, $this->paymentRequest($row), $id);
    }

    public function paymentReceipt(string $id, string $token): string
    {
        $row = $this->authorizedRow($id, $token);
        $checkout = CheckoutReservation::agent($row['booking_id'] ?? 0);
        if (empty($checkout['reference']) || empty($checkout['delegated']['paid_at'])) return '';
        return GuestPaymentChallenge::receipt($checkout['reference'], $checkout['delegated']['paid_at']);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function paymentRequest(array $row): array
    {
        $scope = GuestPayments::scope($this->store, $row);
        return array_intersect_key($row['delegated'],
            array_flip(['provider', 'merchant', 'seller_profile', 'currency', 'amount_minor', 'environment', 'payment_method']))
            + ['expires_at' => gmdate('Y-m-d\TH:i:s\Z', $scope->expiresAt()),
                'shared_metadata' => ['daytidy_site' => $scope->site(), 'daytidy_quote' => $scope->quote(),
                    'daytidy_binding' => $scope->binding(), 'daytidy_seller_profile' => $scope->sellerProfile()]];
    }

    /** @return array<mixed> */
    private function authorizedRow(string $id, string $token): array
    {
        $row = $this->row($id);
        $this->authorize($row, $token);
        return $row;
    }

    /** @return array<mixed> */
    private function row(string $id): array
    {
        $row = preg_match('/^[a-f0-9]{64}$/D', $id) ? $this->store->get('operations', $id) : null;
        if (!$row || $row['operation'] !== self::OPERATION) throw new ServiceError(ServiceError::NOT_FOUND);
        return $row;
    }

    /** @param array<string, mixed> $row */
    private function authorize(array $row, string $token): void
    {
        $this->assertCapability($row, $token);
        if ($row['status_until'] <= time()) throw new ServiceError('idempotency_expired');
    }

    /** @param array<string, mixed> $row */
    private function assertCapability(array $row, string $token): void
    {
        if (!is_ssl() || !preg_match('/^[a-f0-9]{64}$/D', $token) || $row['audience'] !== Site::resource()
            || !hash_equals($row['capability'], $this->capability($token)))
            throw new ServiceError(ServiceError::NOT_FOUND);
    }

    private function capability(string $token): string
    {
        return $this->store->digest('guest-capability', $token);
    }

    /** @param array<string, mixed> $row */
    private function assertSame(array $row, string $hash): void
    {
        if (!hash_equals($row['hash'], $hash)) throw new ServiceError('idempotency_conflict');
    }

    private function codeHash(string $id, string $code): string
    {
        return $this->store->digest('guest-verification', $id . ':' . $code);
    }

    /** @return array<mixed> */
    private function snapshot(string $id): array
    {
        $snapshot = $this->store->get('snapshots', $id);
        if (!$snapshot || $snapshot['kind'] !== 'guest_quote' || $snapshot['expires'] <= time())
            throw new ServiceError(ServiceError::QUOTE_EXPIRED);
        return $snapshot;
    }

    /** @param array<string, mixed> $row */
    private function command(array $row): stdClass
    {
        return Canonical::parse($this->store->open($row['sealed'], $row['operation_id'])['command']);
    }

    private function maySkipVerification(Selection $selection): bool
    {
        return BookingCommands::guestRegistration() === 'none'
            && GuestSettings::allowsUnverified($this->store, $selection->offeringId())
            && $this->bookings->guestHasSpareCapacity($selection);
    }

    private function duplicateKey(string $contact, Selection $selection): string
    {
        $normalized = $selection->toArray();
        $normalized['items'] = array_map(static fn(array $item): stdClass => (object) $item, $selection->items());
        return $this->store->stableDigest('guest-duplicate', $contact . ':' . Canonical::encode((object) $normalized, true));
    }

    /**
     * @param list<string> $optional
     * @param list<string> $required
     */
    public static function shape(stdClass $value, array $required, array $optional = []): void
    {
        $keys = array_keys(get_object_vars($value));
        if (array_diff($required, $keys) || array_diff($keys, array_merge($required, $optional)))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
    }
}
