<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\DurableWrite;
use DayTidy\Application\ServiceError;
use DayTidy\Db;

/** Owner ledger transaction boundary; contains only server-derived authority. */
final class OwnerOperation implements DurableWrite
{
    public const KIND = 'native.owner';
    private Store $store;
    /** @var array<string, mixed> */
    private array $row;
    /** @var callable():void */
    private $authorize;
    /** @var callable(int):array<mixed> */
    private $readBack;

    /**
     * @param array<mixed> $row
     */
    public function __construct(Store $store, array $row, callable $authorize, callable $readBack)
    {
        $this->store = $store;
        $this->row = $row;
        $this->authorize = $authorize;
        $this->readBack = $readBack;
    }
    public function id(): string { return $this->row['operation_id']; }
    /**
     * @return array<mixed>
     */
    public function row(): array { return $this->row; }
    public function reference(): string { return $this->row['draft_reference']; }
    public function assertActive(): void
    {
        ($this->authorize)();
        $current = $this->store->get('operations', $this->id());
        if (!$current || $current['state'] !== 'processing' || !hash_equals($current['request_hash'], $this->row['request_hash']))
            throw new ServiceError('invalid_state');
    }
    public function beginBusinessWrite(): void
    {
        $this->assertActive();
        $this->row['write_started'] = true;
        $this->save();
    }
    public function lockAuthority(Db $db): void
    {
        $this->store->beginExternalTransaction();
        $wpdb = $db->wpdb();
        $user = get_current_user_id();
        foreach ([$wpdb->users, $wpdb->usermeta] as $table) Store::assertTransactional($db, $table);
        if ($db->query($db->prepare("SELECT ID FROM $wpdb->users WHERE ID=%d FOR UPDATE", $user)) !== 1
            || $db->query($db->prepare("SELECT umeta_id FROM $wpdb->usermeta WHERE user_id=%d FOR UPDATE", $user)) === false)
            throw new ServiceError('permission_denied');
        clean_user_cache($user);
        wp_set_current_user(0);
wp_set_current_user($user);
        $this->assertActive();
    }
    public function releaseAuthority(): void { $this->store->endExternalTransaction(); }
    public function associate(Db $db, int $booking_id): void
    {
        $this->assertActive();
        if ($booking_id) $this->row['booking_id'] = $booking_id;
        $result = ($this->readBack)($booking_id);
        $this->row['state'] = 'succeeded';
        $this->row['sealed_result'] = $this->store->seal($result, 'owner-result:' . $this->id());
        $this->row['result_until'] = time() + DAY_IN_SECONDS;
        $this->save();
        $this->store->put('effects', $this->id(), ['operation_id' => $this->id(), 'state' => 'pending', 'updated' => time()],
            '', 0, null, time() + 120);
    }
    public function dispatchEffects(callable $deliver): void
    {
        $this->releaseAuthority();
        (new OperationLedger($this->store))->effects($this->row, $deliver, new Activity($this->store));
    }
    public function failed(string $code, bool $uncertain): void
    {
        $this->releaseAuthority();
        // A committed result takes precedence over a lost response or effect failure.
        $current = $this->store->get('operations', $this->id());
        if (($current['state'] ?? '') === 'succeeded') { $this->row = $current;
return; }

        $this->row = $current ?? $this->row;
        unset($this->row['sealed_result']);
        $this->row['state'] = $uncertain ? 'recovery_required' : 'failed';
        $this->row['code'] = $uncertain ? 'outcome_unknown' : $code;
        $this->save();
    }
    private function save(): void
    {
        $processing = $this->row['state'] === 'processing';
        $this->store->put('operations', $this->id(), $this->row, '', $processing ? 0 : time() + 30 * DAY_IN_SECONDS,
            null, $processing ? $this->row['lease_until'] : ($this->row['result_until'] ?? 0));
    }
    /**
     * A narrow named lock coordinates identical retries, independently of capacity locks.
     * @template T
     * @param callable():T $work
     * @return T
     */
    public static function serialized(Store $store, string $id, callable $work)
    {
        $db = $store->database();
        $key = 'daytidy_owner_' . substr($store->stableDigest('owner-lock', $id), 0, 48);
        if ((int) $db->getVar($db->prepare('SELECT GET_LOCK(%s,5)', $key)) !== 1) throw new ServiceError('operation_pending');
        try { return $work(); }
        finally { $db->getVar($db->prepare('SELECT RELEASE_LOCK(%s)', $key)); }
    }
}
