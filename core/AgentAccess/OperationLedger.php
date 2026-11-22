<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\Cancellation;
use DayTidy\Posts\Booking as BookingPost;
use Throwable;

final class OperationLedger
{
    private const LEASE = 120;
    private Store $store;

    public function __construct(Store $store) { $this->store = $store; }

    /**
     * Dispatch the canonical after-hooks once, independently of the committed result.
     * @param array<mixed> $effects
     * @param array<string, mixed> $row
     */
    public function dispatchCancellationEffects(array $row, array $effects, Activity $activity): void
    {
        try
        {
            $this->effects($row, static function () use ($effects): void
            {
                $failure = null;
                foreach ($effects as $effect)
                {
                    try { $effect(); }
                    catch (Throwable $error) { $failure = $failure ?? $error; }
                }

                if ($failure !== null) throw $failure;
            }, $activity);
        }
        catch (Throwable $ignored) { /* Maintenance retains unresolved effects. */ }
    }

    /**
     * Claim post-commit dispatch once. A thrown hook leaves explicit manual recovery evidence.
     * @param array<mixed> $row
     * @param callable(): void $deliver
     */
    public function effects(array $row, callable $deliver, Activity $activity): void
    {
        $id = $row['operation_id'];
        $claimed = $this->store->atomic(function () use ($id): bool
        {
            $effect = $this->store->get('effects', $id);
            if (!$effect || $effect['state'] !== 'pending') return false;
            $effect['state'] = 'dispatching';
            $effect['updated'] = time();
            $this->store->put('effects', $id, $effect, '', 0, null, time() + self::LEASE);
            return true;
        });
        if (!$claimed) return;
        $state = 'dispatched';
        try { $deliver(); }
        catch (Throwable $error) { $state = 'manual_review'; }

        $this->store->atomic(function () use ($id, $row, $state, $activity): void
        {
            $effect = $this->store->get('effects', $id);
            if (!$effect || $effect['state'] !== 'dispatching') return;
            $effect['state'] = $state;
            $effect['updated'] = time();
            $this->store->put('effects', $id, $effect, $state === 'dispatched' ? '' : $id, $state === 'dispatched' ? time() + 30 * DAY_IN_SECONDS : 0);
            $activity->audit('booking_effects', $state, $row, '', (string) ($row['target']['booking_id'] ?? ''));
        });
    }

    public function maintain(): void
    {
        // WordPress callbacks can have unknowable external effects. Never replay a batch after process loss.
        $db = $this->store->database();
        $table = $this->store->table('effects');
        $rows = $db->getCol($db->prepare(
            "SELECT record_key FROM $table WHERE site_id=%s AND scrub_at>0 AND scrub_at<=%d ORDER BY scrub_at LIMIT 100",
            $this->store->site(), time()
        ));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        foreach ($rows as $id)
        {
            $this->store->atomic(function () use ($id): void
            {
                $effect = $this->store->get('effects', $id);
                if (!$effect || !in_array($effect['state'], ['pending', 'dispatching'], true)
                    || $effect['updated'] > time() - self::LEASE) return;
                $effect['state'] = 'manual_review';
                $this->store->put('effects', $id, $effect, $id);
                (new Activity($this->store))->audit('booking_effects', 'manual_review', $effect);
            });
        }

        $this->store->expireResults(time());
        $this->store->recoverAbandoned(time() - 10 * MINUTE_IN_SECONDS);
    }

    /** An operator may close an uncertain operation only after checking durable business evidence. */
    public function reconcileUncommitted(string $id, Activity $activity): void
    {
        Administration::authorize();
        $this->store->atomic(function () use ($id, $activity): void
        {
            $row = $this->store->get('operations', $id);
            if (!$row || $row['state'] !== 'recovery_required'
                || !in_array($row['operation'], [GuestOperations::OPERATION, GuestCancellation::OPERATION], true)
                || isset($row['booking_id']) || $row['lease_until'] > time())
                throw new ServiceError(ServiceError::INVALID_STATE);
            $db = $this->store->database();
            $meta = $db->wpdb()->postmeta;
            $reference = $row['draft_reference'] ?? $id;
            $evidence = $row['operation'] === GuestCancellation::OPERATION ? $db->getVar($db->prepare(
                "SELECT 1 FROM $meta WHERE post_id=%d AND meta_key=%s AND meta_value=%s LIMIT 1",
                $row['target']['booking_id'], Cancellation::META_OPERATION, $id
            )) : $db->getVar($db->prepare(
                "SELECT 1 FROM #__posts WHERE post_type=%s AND post_content=%s
                 UNION ALL SELECT 1 FROM #__daytidy_payment_transactions WHERE ref_id=%s LIMIT 1",
                BookingPost::PT, $reference, $reference
            ));
            if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if ($evidence || $this->store->get('effects', $id)) throw new ServiceError(ServiceError::INVALID_STATE);
            $row['state'] = 'failed';
            $row['error'] = ServiceError::TEMPORARILY_UNAVAILABLE;
            if ($row['operation'] === GuestCancellation::OPERATION)
                $row['result'] = ['error' => ['code' => ServiceError::TEMPORARILY_UNAVAILABLE]];
            unset($row['sealed'], $row['code_hash']);
            $this->store->put('operations', $id, $row, '', $row['status_until']);
            $activity->audit('operation_recovery', 'closed', $row);
        });
    }
}
