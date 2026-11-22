<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\StateService;
use DayTidy\Data\BookingStatus;
use DayTidy\Entities\Booking;
use DayTidy\Modules\Booking\CustomerPortal\CancellationPolicy;
use DayTidy\Modules\Notifications\GuestVerificationEmail;
use DayTidy\Modules\Notifications\Registry;
use DayTidy\Posts\Booking as BookingPost;
use stdClass;
use Throwable;

final class GuestCancellation
{
    public const HEADER = 'DayTidy-Cancellation-Token';
    public const REQUEST = 'guest.booking.cancel.request';
    public const OPERATION = 'guest.booking.cancel.confirm';
    public const MAIL_HOOK = 'daytidy-agent-guest-cancellation-code';

    private const INTENT = 'cancel_booking';
    private const LEASE = 120;
    private const ATTEMPTS = 5;

    private Store $store;

    public function __construct(Store $store)
    {
        $this->store = $store;
    }

    /** @return array{0:array<string,mixed>,1:string} */
    public function request(stdClass $input, Activity $activity, bool $a2a = false): array
    {
        GuestOperations::shape($input, ['reference', 'email']);
        $reference = self::reference($input->reference);
        $email = self::email($input->email);
        if ($email === '') throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $this->requireEnabled($a2a);
        $contact = $this->contact($email);
        $activity->limit('guest_cancellation_start');
        // Charge even when no booking matches, so the budget cannot reveal a recipient.
        $activity->limit('mail', ['address' => $contact]);

        $id = Store::id();
        $token = Store::id();
        $row = $this->store->atomic(function () use ($id, $token, $reference, $contact, $a2a): array
        {
            $this->requireEnabled($a2a);
            $identity = $this->store->identity();
            $now = time();
            $row = [
                'operation_id' => $id, 'operation' => self::OPERATION, 'state' => 'pending_verification',
                'capability' => $this->capability($id, $token), 'key_version' => $identity['key_version'],
                'audience' => Site::resource(), 'home' => Site::canonicalHome(),
                'reference_digest' => $this->store->digest('guest-cancellation-reference', $reference),
                'contact' => $contact, 'sealed' => $this->store->seal(['reference' => $reference], $id),
                'attempts' => 0, 'grant_expires' => $now + 10 * MINUTE_IN_SECONDS,
                'status_until' => $now + DAY_IN_SECONDS,
            ];
            $this->save($row);
            return $row;
        });

        // Both cover and matching requests enqueue identical work. Only the worker looks up a booking.
        try
        {
            if (wp_schedule_single_event(time(), self::MAIL_HOOK, [$id], true) !== true)
                $activity->audit('guest_cancellation_mail', 'delivery_failed', $row, 'schedule_failed');
            else if (defined('REST_REQUEST') && REST_REQUEST && has_action('shutdown', '_wp_cron') === false
                && !(defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) && !(defined('ALTERNATE_WP_CRON') && ALTERNATE_WP_CRON))
            {
                // Older WordPress versions check for due events before the REST handler runs.
                add_action('shutdown', [self::class, 'spawnQueuedMail'], 10, 0);
            }
        }
        catch (Throwable $ignored) { /* The same challenge response is returned even when scheduling fails. */ }

        return [$this->projection($row), $token];
    }

    public static function spawnQueuedMail(): void
    {
        spawn_cron();
    }

    public static function deliver(string $id): void
    {
        try
        {
            $operation = new self(new Store());
            $operation->sendCode($id, new Activity($operation->store));
        }
        catch (Throwable $ignored) { /* An undelivered challenge stays generic and expires normally. */ }
    }

    private function sendCode(string $id, Activity $activity): void
    {
        $row = $this->store->get('operations', $id);
        if (!$this->awaitingMail($row)) return;
        $reference = $this->store->open($row['sealed'], $id)['reference'];
        $booking = $this->findBooking($reference);
        $email = $this->matchingEmail($booking, $row);
        $code = (string) random_int(100000, 999999);
        $issued = $this->store->atomic(function () use ($id, $booking, $email, $code): bool
        {
            $current = $this->store->get('operations', $id);
            if (!$this->awaitingMail($current)) return false;
            unset($current['sealed']);
            $issue = $email !== '' && $this->matchingEmail($booking, $current) === $email;
            if ($issue)
            {
                $current['target'] = ['booking_id' => $booking];
                $current['code_hash'] = $this->codeHash($current, $code);
            }

            $this->save($current);
            return $issue;
        });
        if (!$issued) return;

        try
        {
            $sent = GuestVerificationEmail::send(Registry::TRIGGER_GUEST_CANCELLATION_VERIFICATION_CODE,
                $email, $code, new Booking($booking));
        }
        catch (Throwable $ignored) { $sent = false; }

        if (!$sent)
        {
            $this->store->atomic(function () use ($id): void
            {
                $current = $this->store->get('operations', $id);
                if (($current['state'] ?? '') !== 'pending_verification') return;
                unset($current['target'], $current['code_hash']);
                $this->save($current);
            });
        }

        $activity->audit('guest_cancellation_mail', $sent ? 'allowed' : 'delivery_failed', $row);
    }

    /** @param array<string, mixed>|null $row */
    private function awaitingMail(?array $row): bool
    {
        return ($row['operation'] ?? '') === self::OPERATION && $row['state'] === 'pending_verification'
            && isset($row['sealed']) && $row['grant_expires'] > time()
            && $this->liveSite($row) && GuestSettings::cancellationMailEnabled($this->store);
    }

    /** @return array<string,mixed> */
    public function confirm(string $id, string $token, stdClass $input, string $key, Activity $activity, bool $a2a = false): array
    {
        $activity->limit('guest_cancellation_confirm');
        GuestOperations::shape($input, ['reference', 'intent', 'verification_code']);
        if (!is_string($input->intent) || !is_string($input->verification_code)
            || !preg_match('/^[0-9]{6}$/D', $input->verification_code))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $reference = self::reference($input->reference);
        $keyDigest = $this->store->digest('guest-cancellation-idempotency', Canonical::idempotencyKey($key));
        $hash = $this->store->digest('guest-cancellation-command', Canonical::encode($input));
        $row = $this->store->atomic(function () use ($id, $token, $input, $reference, $keyDigest, $hash, $a2a, $activity): ?array
        {
            $current = $this->authorized($id, $token);
            if (isset($current['command_hash']))
            {
                if (!hash_equals($current['key_digest'], $keyDigest) || !hash_equals($current['command_hash'], $hash))
                    throw new ServiceError('idempotency_conflict');
                if ($current['state'] !== 'processing' || $current['write_started']
                    || $current['lease_until'] > time() || $current['grant_expires'] <= time()) return $current;
            }
            else
            {
                $this->requireEnabled($a2a);
                if ($input->intent !== self::INTENT) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                if ($current['grant_expires'] <= time() || $current['attempts'] >= self::ATTEMPTS) return null;
                $matches = hash_equals($current['reference_digest'], $this->store->digest('guest-cancellation-reference', $reference))
                    && isset($current['code_hash']) && hash_equals($current['code_hash'], $this->codeHash($current, $input->verification_code));
                if (!$matches)
                {
                    $current['attempts']++;
                    if ($current['attempts'] >= self::ATTEMPTS) unset($current['sealed'], $current['code_hash']);
                    $this->save($current);
                    $activity->audit('guest_cancellation_verify', 'denied', $current, 'verification_failed');
                    return null;
                }

                $prior = $this->store->get('limits', $keyDigest);
                if ($prior && $prior['expires'] > time() && $prior['operation_id'] !== $id)
                    throw new ServiceError('idempotency_conflict');
                $this->store->put('limits', $keyDigest, ['operation_id' => $id, 'expires' => $current['status_until']],
                    '', $current['status_until']);
                $current['command_hash'] = $hash;
                $current['key_digest'] = $keyDigest;
                unset($current['code_hash']);
            }

            $this->requireEnabled($a2a);
            $current['state'] = 'processing';
            $current['write_started'] = false;
            $current['lease'] = Store::id();
            $current['lease_until'] = time() + self::LEASE;
            $this->save($current);
            return $current + ['claimed' => true];
        });
        if ($row === null) throw new ServiceError('verification_failed');

        if (!empty($row['claimed'])) $this->execute($row, $token, $activity, $a2a);
        return $this->projection($this->authorized($id, $token));
    }

    /** @return array<string,mixed> */
    public function status(string $id, string $token, Activity $activity): array
    {
        $activity->limit('guest_cancellation_status');
        return $this->projection($this->authorized($id, $token));
    }

    /** @param array<string, mixed> $row */
    private function execute(array $row, string $token, Activity $activity, bool $a2a): void
    {
        $booking = $row['target']['booking_id'];
        $id = $row['operation_id'];
        try
        {
            $writer = new CancellationWriter($this->store);
            $effects = $writer->commit($booking, true,
                function () use ($row, $token, $a2a): void
                {
                    $this->store->atomic(function () use ($row, $token, $a2a): void
                    {
                        $current = $this->claim($row, $token, false);
                        $this->requireEnabled($a2a);
                        $current['write_started'] = true;
                        $this->save($current);
                    });
                },
                function () use ($row, $token, $booking, $id, $activity, $a2a): array
                {
                    $this->store->beginExternalTransaction();
                    $current = $this->claim($row, $token, true);
                    if (!$this->matchingEmail($booking, $current)) throw new ServiceError(ServiceError::NOT_FOUND);
                    $policy = new CancellationPolicy();
                    if (!$policy->allowed($booking))
                    {
                        $reason = $policy->lastReasonCode() ?: 'policy_denied';
                        if ($reason === 'policy_denied' && CheckoutReservation::blocksCustomerCancellation($booking))
                            $reason = 'checkout_in_progress';
                        throw new ServiceError($reason);
                    }

                    $this->requireEnabled($a2a);
                    if (CheckoutReservation::hasCheckoutHold($booking)) throw new ServiceError('checkout_in_progress');

                    return ['source' => 'agent', 'actor' => 'customer', 'user_id' => 0,
                        'operation_id' => $id, 'request_id' => $activity->request()];
                },
                function (?string $paymentBefore) use ($row, $token, $booking, $id, $activity): void
                {
                    $state = (new StateService())->state($booking);
                    if ($state['booking'] !== BookingStatus::CANCELLED || $state['payment'] !== $paymentBefore)
                        throw new ServiceError(ServiceError::INVALID_STATE);
                    $current = $this->claim($row, $token, true);
                    if (!$this->matchingEmail($booking, $current)) throw new ServiceError(ServiceError::INVALID_STATE);
                    $current['state'] = 'succeeded';
                    $current['booking_id'] = $booking;
                    $current['result'] = ['reference' => (string) get_post_meta($booking, 'daytidy_ref', true),
                        'booking_status' => $state['booking'], 'payment_status' => $state['payment']];
                    $this->save($current);
                    $this->store->put('effects', $id, ['operation_id' => $id, 'booking_id' => $booking,
                        'state' => 'pending', 'updated' => time(), 'trace' => $activity->request()],
                        '', 0, null, time() + self::LEASE);
                    $activity->audit('guest_cancellation_commit', 'allowed', $current, '', (string) $booking);
                });
        }
        catch (Throwable $error)
        {
            $this->recordFailure($row, $error, $activity);
            return;
        }

        (new OperationLedger($this->store))->dispatchCancellationEffects($row, $effects, $activity);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<mixed>
     */
    private function claim(array $row, string $token, bool $started): array
    {
        $current = $this->authorized($row['operation_id'], $token);
        if ($current['state'] !== 'processing' || $current['lease_until'] <= time()
            || $current['lease'] !== $row['lease'] || $current['write_started'] !== $started)
            throw new ServiceError('operation_pending');
        if ($current['grant_expires'] <= time()) throw new ServiceError('verification_failed');
        return $current;
    }

    /** @param array<string, mixed> $row */
    private function recordFailure(array $row, Throwable $error, Activity $activity): void
    {
        $this->store->atomic(function () use ($row, $error, $activity): void
        {
            $current = $this->store->get('operations', $row['operation_id']);
            if (($current['state'] ?? '') !== 'processing' || $current['lease'] !== $row['lease']) return;
            $reason = $error instanceof ServiceError ? $error->reason() : ServiceError::TEMPORARILY_UNAVAILABLE;
            $knownDenial = in_array($reason, [ServiceError::FEATURE_UNAVAILABLE, ServiceError::NOT_FOUND,
                ServiceError::INVALID_STATE, 'verification_failed', 'disabled', 'terminal', 'started', 'cutoff',
                'policy_denied', 'checkout_in_progress'], true);
            if (!$knownDenial)
            {
                if ($current['write_started']) $current['state'] = 'recovery_required';
                else $current['lease_until'] = time();
            }
            else
            {
                $current['state'] = 'failed';
                $current['result'] = ['error' => ['code' => $reason]];
            }

            $this->save($current);
            $activity->audit('guest_cancellation_commit', 'denied', $current,
                $knownDenial ? $reason : ServiceError::TEMPORARILY_UNAVAILABLE);
        });
    }

    /** @param array<string, mixed> $row */
    private function save(array $row): void
    {
        $state = $row['state'];
        $expires = in_array($state, ['processing', 'recovery_required'], true) ? 0 : $row['status_until'];
        $scrub = $state === 'pending_verification' ? $row['grant_expires'] : 0;
        if ($state === 'processing') $scrub = $row['write_started'] ? $row['lease_until'] : $row['grant_expires'];
        $this->store->put('operations', $row['operation_id'], $row, '', $expires, null, $scrub);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<mixed>
     */
    private function projection(array $row): array
    {
        $state = $row['state'];
        if ($state === 'processing' && $row['write_started'] && $row['lease_until'] <= time()) $state = 'recovery_required';
        if (($state === 'pending_verification' || $state === 'processing' && !$row['write_started'])
            && $row['grant_expires'] <= time())
        {
            $state = 'failed';
            $row['result'] = ['error' => ['code' => 'verification_failed']];
        }

        $base = ['operation_id' => $row['operation_id'], 'state' => $state, 'next_action' => ['type' => 'none']];
        if ($state === 'succeeded') return $base + $row['result'];
        if ($state === 'failed') return $base + ['code' => $row['result']['error']['code']];
        if ($state === 'pending_verification') $base['next_action'] = ['type' => 'verify_email'];
        else
        {
            $base['next_action'] = ['type' => $state === 'processing' ? 'retry' : 'poll'];
            $base['retry_after'] = 5;
        }

        return $base;
    }

    /** @return array<mixed> */
    private function authorized(string $id, string $token): array
    {
        if (!is_ssl() || !preg_match('/^[a-f0-9]{64}$/D', $id) || !preg_match('/^[a-f0-9]{64}$/D', $token))
            throw new ServiceError(ServiceError::NOT_FOUND);
        $row = $this->store->get('operations', $id);
        if (($row['operation'] ?? '') !== self::OPERATION || !$this->liveSite($row)
            || !hash_equals($row['capability'], $this->capability($id, $token)))
            throw new ServiceError(ServiceError::NOT_FOUND);
        if ($row['status_until'] <= time()) throw new ServiceError('idempotency_expired');
        return $row;
    }

    /** @param array<string, mixed> $row */
    private function liveSite(array $row): bool
    {
        return $row['key_version'] === $this->store->identity()['key_version']
            && $row['audience'] === Site::resource() && Site::matchesHome($row);
    }

    private function requireEnabled(bool $a2a): void
    {
        if (!GuestSettings::cancellationEnabled($this->store)
            || $a2a && Site::a2aStatus($this->store) !== 'available')
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
    }

    private function findBooking(string $reference): int
    {
        $db = $this->store->database();
        $wpdb = $db->wpdb();
        // Exact guest reference lookup. Booking::refToId() also interprets numeric input as a post ID.
        $ids = $db->getCol($db->prepare(
            "SELECT DISTINCT p.ID FROM $wpdb->posts p
             JOIN $wpdb->postmeta ref ON ref.post_id=p.ID AND ref.meta_key='daytidy_ref' AND BINARY ref.meta_value=%s
             JOIN $wpdb->postmeta origin ON origin.post_id=p.ID AND origin.meta_key='daytidy_public_guest' AND origin.meta_value='1'
             WHERE p.post_type=%s AND p.post_status='publish' LIMIT 2", $reference, BookingPost::PT
        ));
        if ($wpdb->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return count($ids) === 1 ? (int) $ids[0] : 0;
    }

    /** @param array<string, mixed> $row */
    private function matchingEmail(int $booking, array $row): string
    {
        if ($booking < 1 || get_post_type($booking) !== BookingPost::PT || get_post_status($booking) !== 'publish'
            || (string) get_post_meta($booking, 'daytidy_public_guest', true) !== '1') return '';
        $reference = (string) get_post_meta($booking, 'daytidy_ref', true);
        if (!hash_equals($row['reference_digest'], $this->store->digest('guest-cancellation-reference', $reference))) return '';
        $stored = (string) get_post_meta($booking, 'daytidy_email', true);
        $email = self::email($stored);
        return $email !== '' && hash_equals($row['contact'], $this->contact($email)) ? $stored : '';
    }

    private function capability(string $id, string $token): string
    {
        return $this->store->digest('guest-cancellation-capability', $id . ':' . $token);
    }

    private function contact(string $email): string
    {
        return $this->store->stableDigest('guest-contact', $email);
    }

    /** @param array<string, mixed> $row */
    private function codeHash(array $row, string $code): string
    {
        return $this->store->digest('guest-cancellation-code', implode(':', [
            $row['operation_id'], $row['target']['booking_id'], $row['contact'], self::INTENT, $code,
        ]));
    }

    /** @param mixed $value */
    private static function reference($value): string
    {
        if (!is_string($value) || $value === '' || strlen($value) > 128 || preg_match('/[\x00-\x1f\x7f]/', $value))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        return $value;
    }

    /** @param mixed $value */
    private static function email($value): string
    {
        return is_string($value) && strlen($value) <= 127 && is_email($value) ? strtolower($value) : '';
    }
}
