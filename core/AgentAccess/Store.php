<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\Configuration\OfferingImageUpload;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;
use DayTidy\Db;
use DayTidy\Db\Schema;
use Throwable;

final class Store
{
    public const NATIVE_CONFIGURATION_OPERATION = 'native.configuration';
    private const TABLES = ['site', 'snapshots', 'operations', 'effects', 'audit', 'limits'];
    private const VERSION = '4';
    private const VERSION_OPTION = 'daytidy_agent_schema_version';

    private Db $db;
    private int $blog;
    private string $site;
    private ?int $transactionConnection = null;
    /** @var array<string, true> */
    private array $transactionTables = [];

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?? new Db();
        $this->blog = (int) get_current_blog_id();
        if (get_option(self::VERSION_OPTION) !== self::VERSION) $this->unavailable();

        $row = $this->row('site', 'identity', '');
        if (!$row || !preg_match('/^[a-f0-9]{64}$/D', $row['site_id'] ?? '')) $this->unavailable();
        $this->site = $row['site_id'];
    }

    public static function id(): string
    {
        return bin2hex(random_bytes(32));
    }

    /** @return list<string> */
    public static function tables(): array
    {
        return array_map(static fn(string $name): string => 'daytidy_agent_' . $name, self::TABLES);
    }

    public static function install(): void
    {
        $version = get_option(self::VERSION_OPTION);
        if ($version === self::VERSION) return;
        $db = new Db();
        $schema = new Schema($db);
        $collation = $db->charsetCollate();
        $tables = [];
        foreach (self::TABLES as $kind)
        {
            $table = $db->table('daytidy_agent_' . $kind);
            $tables[$kind] = $table;
            // dbDelta expects one definition per line and can interpret blank lines as empty indexes.
            $schema->dbDelta("CREATE TABLE $table (
                site_id char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                record_key char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                parent_key char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
                expires_at bigint unsigned NOT NULL DEFAULT 0,
                scrub_at bigint unsigned NOT NULL DEFAULT 0,
                payload longtext NOT NULL,
                PRIMARY KEY  (site_id,record_key),
                KEY parent_key (site_id,parent_key,record_key),
                KEY expires_at (expires_at),
                KEY scrub_at (site_id,scrub_at)
            ) ENGINE=InnoDB $collation;", 'installing Agent Access storage');
        }

        self::assertInstalledSchema($db, $tables);

        $table = $db->table('daytidy_agent_site');
        $id = self::id();
        $inserted = $db->query($db->prepare(
            "INSERT IGNORE INTO $table (site_id,record_key,parent_key,expires_at,payload) VALUES ('','identity','',0,%s)",
            self::encode(['site_id' => $id, 'enabled' => false, 'audience' => '', 'key_version' => 1])
        ));
        if ($inserted === false || $db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        update_option(self::VERSION_OPTION, self::VERSION, false);
    }

    /** @param array<string, string> $tables Keyed by Agent Access record kind. */
    private static function assertInstalledSchema(Db $db, array $tables): void
    {
        $names = array_values($tables);
        self::assertEngines($db, $names);
        $placeholders = implode(',', array_fill(0, count($names), '%s'));
        // Read the final metadata together after dbDelta has finished updating each table.
        $indexRows = $db->getResults($db->prepare(
            "SELECT DISTINCT TABLE_NAME AS table_name, INDEX_NAME AS index_name FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ($placeholders)", $names
        ), ARRAY_A);
        self::assertSchemaQuery($db);
        $indexes = [];
        foreach ($indexRows as $row) $indexes[$row['table_name']][$row['index_name']] = true;

        $required = array_fill_keys(['PRIMARY', 'parent_key', 'expires_at', 'scrub_at'], true);
        foreach ($tables as $table)
            if (array_diff_key($required, $indexes[$table] ?? []))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    private static function assertSchemaQuery(Db $db): void
    {
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    public static function assertTransactional(Db $db, string $table): void
    {
        self::assertEngines($db, [$table]);
    }

    /** @param list<string> $tables */
    private static function assertEngines(Db $db, array $tables): void
    {
        $placeholders = implode(',', array_fill(0, count($tables), '%s'));
        $count = $db->getVar($db->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB' AND TABLE_NAME IN ($placeholders)", $tables
        ));
        if ($db->wpdb()->last_error || (int) $count !== count($tables))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    public function blog(): int
    {
        return $this->blog;
    }

    public function site(): string
    {
        return $this->site;
    }

    public function database(): Db
    {
        return $this->db;
    }

    /** @return array<string, mixed> */
    public function identity(bool $lock = false): array
    {
        $row = $this->row('site', 'identity', '', $lock);
        if (($row['site_id'] ?? '') !== $this->site) throw new ServiceError('unauthenticated');
        return $row;
    }

    /** @param array<string, mixed> $identity */
    public function saveIdentity(array $identity): void
    {
        $this->put('site', 'identity', $identity, '', 0, '');
    }

    /** @return array<string, mixed>|null */
    public function get(string $kind, string $key): ?array
    {
        return $this->row($kind, $key, $this->site);
    }

    /** @return array<string, mixed>|null */
    private function row(string $kind, string $key, string $site, bool $lock = false): ?array
    {
        $table = $this->table($kind);
        $row = $this->db->getVar($this->db->prepare(
            "SELECT payload FROM $table WHERE site_id = %s AND record_key = %s" . ($lock ? ' FOR UPDATE' : ''),
            $site, $key
        ));
        $this->check();
        return $row === null ? null : self::decode((string) $row);
    }

    /** @param array<string, mixed> $data */
    public function put(string $kind, string $key, array $data, string $parent = '', int $expires = 0, ?string $site = null, int $scrub = 0): void
    {
        $table = $this->table($kind);
        $values = [$site ?? $this->site, $key, $parent, $expires, $scrub, self::encode($data)];
        $values[] = $this->transactionConnection ?? $this->connectionId();
        if ($this->transactionConnection !== null) $this->assertConnection($this->transactionConnection);
        $result = $this->db->query($this->db->prepare(
            "INSERT INTO $table (site_id,record_key,parent_key,expires_at,scrub_at,payload)
             SELECT %s,%s,%s,%d,%d,%s FROM DUAL WHERE CONNECTION_ID()=%d
             ON DUPLICATE KEY UPDATE parent_key=VALUES(parent_key),expires_at=VALUES(expires_at),scrub_at=VALUES(scrub_at),payload=VALUES(payload)",
            $values
        ));
        if ($result === false) $this->unavailable();
        if ($this->transactionConnection !== null) $this->assertConnection($this->transactionConnection);
    }

    /** @return list<array<string, mixed>> */
    public function recentAudit(int $limit): array
    {
        $table = $this->table('audit');
        $rows = $this->db->getCol($this->db->prepare(
            "SELECT payload FROM $table WHERE site_id=%s AND expires_at>%d
             ORDER BY expires_at DESC, record_key DESC LIMIT %d", $this->site, time(), $limit
        ));
        $this->check();
        return array_map(static fn(string $row): array => self::decode($row), $rows);
    }

    public function delete(string $kind, string $key): void
    {
        $table = $this->table($kind);
        if ($this->transactionConnection !== null) $this->assertConnection($this->transactionConnection);
        if ($this->db->query($this->db->prepare(
            "DELETE FROM $table WHERE site_id=%s AND record_key=%s AND CONNECTION_ID()=%d",
            $this->site, $key, $this->transactionConnection ?? $this->connectionId()
        )) === false)
            $this->unavailable();
        if ($this->transactionConnection !== null) $this->assertConnection($this->transactionConnection);
    }

    public function purge(string $kind, int $now): int
    {
        // Expired records from a clone reset still age out. Unresolved rows have no deletion deadline.
        return $this->atomic(function () use ($kind, $now): int
        {
            $table = $this->table($kind);
            $deleted = $this->db->query($this->db->prepare(
                "DELETE FROM $table WHERE expires_at > 0 AND expires_at <= %d ORDER BY expires_at LIMIT 1000", $now
            ));
            if ($deleted === false) $this->unavailable();
            return $deleted;
        });
    }

    public function expireResults(int $now): void
    {
        $table = $this->table('operations');
        $rows = $this->db->getCol($this->db->prepare(
            "SELECT record_key FROM $table WHERE site_id=%s AND expires_at>0 AND scrub_at>0 AND scrub_at<=%d
             ORDER BY scrub_at LIMIT 100", $this->site, $now
        ));
        $this->check();
        foreach ($rows as $id)
        {
            $this->atomic(function () use ($id, $now): void
            {
                $row = $this->get('operations', $id);
                if (($row['operation'] ?? '') === OwnerOperation::KIND)
                {
                    if (($row['result_until'] ?? PHP_INT_MAX) <= $now)
                    {
                        unset($row['sealed_result']);
                        $row['result_expired'] = true;
                        $this->put('operations', $id, $row, '', time() + 30 * DAY_IN_SECONDS);
                    }

                    return;
                }

                if (($row['operation'] ?? '') === GuestCancellation::OPERATION && $row['state'] === 'pending_verification'
                    && $row['grant_expires'] <= $now)
                {
                    $row['state'] = 'failed';
                    $row['result'] = ['error' => ['code' => 'verification_failed']];
                    unset($row['sealed'], $row['code_hash']);
                    $this->put('operations', $id, $row, '', $row['status_until']);
                    return;
                }

                if (($row['operation'] ?? '') === GuestOperations::OPERATION
                    && in_array($row['state'], ['ready', 'pending_verification'], true) && $row['grant_expires'] <= $now)
                {
                    $row['state'] = 'failed';
                    $row['error'] = ServiceError::QUOTE_EXPIRED;
                    unset($row['sealed'], $row['code_hash']);
                    $this->put('operations', $id, $row, '', $row['status_until']);
                }
            });
        }
    }

    public function recoverAbandoned(int $before): void
    {
        $table = $this->table('operations');
        $ids = $this->db->getCol($this->db->prepare(
            "SELECT record_key FROM $table WHERE site_id=%s AND expires_at=0 AND scrub_at>0 AND scrub_at<=%d
             ORDER BY scrub_at LIMIT 100", $this->site, $before
        ));
        $this->check();
        foreach ($ids as $id)
        {
            $recover = function () use ($id, $before): void
            {
                $row = $this->get('operations', $id);
                if (!$row || $row['state'] !== 'processing' || $row['lease_until'] > $before) return;
                if ($row['operation'] === OwnerOperation::KIND)
                {
                    if (!empty($row['bulk']))
                    {
                        $row['state'] = 'batch_pending';
                        $this->put('operations', $id, $row, '', time() + 30 * DAY_IN_SECONDS, null, $row['result_until']);
                        return;
                    }

                    $row['state'] = !empty($row['write_started']) ? 'recovery_required' : 'failed';
                    $row['code'] = !empty($row['write_started']) ? 'outcome_unknown' : 'stale_preview';
                    $this->put('operations', $id, $row, '', time() + 30 * DAY_IN_SECONDS);
                    (new Activity($this))->audit($row['ability'], $row['state'], $row, $row['code']);
                    return;
                }

                if ($row['operation'] === self::NATIVE_CONFIGURATION_OPERATION)
                {
                    $clean = $row['ability'] === OfferingImageUpload::ABILITY && OfferingImageUpload::cleanAbandoned($row);
                    $row['state'] = $clean ? 'failed' : 'recovery_required';
                    $row['code'] = $clean ? ServiceError::TEMPORARILY_UNAVAILABLE : 'outcome_unknown';
                    $this->put('operations', $id, $row, '', time() + 30 * DAY_IN_SECONDS);
                    (new Activity($this))->audit($row['ability'], $row['state'], $row, $row['code']);
                    return;
                }

                if (!in_array($row['operation'], [GuestOperations::OPERATION, GuestCancellation::OPERATION], true)) return;

                if (($row['write_started'] ?? null) === false)
                {
                    if ($row['grant_expires'] > $before) return;
                    // An expired guest challenge can no longer resume a command that never started.
                    $row['state'] = 'failed';
                    unset($row['sealed'], $row['code_hash']);
                    if ($row['operation'] === GuestCancellation::OPERATION)
                    {
                        $row['result'] = ['error' => ['code' => 'verification_failed']];
                        $this->put('operations', $id, $row, '', $row['status_until']);
                    }
                    else
                    {
                        $row['error'] = ServiceError::QUOTE_EXPIRED;
                        $this->put('operations', $id, $row, '', $row['status_until']);
                    }

                    (new Activity($this))->audit('operation_recovery', 'expired', $row);
                    return;
                }

                $row['state'] = 'recovery_required';
                unset($row['sealed'], $row['code_hash']);
                $this->put('operations', $id, $row);
                (new Activity($this))->audit('operation_recovery', 'manual_review', $row);
            };
            if (($this->get('operations', $id)['ability'] ?? null) === OfferingImageUpload::ABILITY)
            {
                try { (new WriteLock($this->db))->run(function () use ($recover): void { $this->atomic($recover);
}); }
                catch (ServiceError $error)
                {
                    if ($error->reason() !== ServiceError::TEMPORARILY_UNAVAILABLE) throw $error;
                }
            }
            else $this->atomic($recover);
        }
    }

    public function table(string $kind): string
    {
        if ((int) get_current_blog_id() !== $this->blog || !in_array($kind, self::TABLES, true)) $this->unavailable();
        $table = $this->db->table('daytidy_agent_' . $kind);
        if ($this->transactionConnection !== null && !isset($this->transactionTables[$kind]))
        {
            self::assertTransactional($this->db, $table);
            $this->assertConnection($this->transactionConnection);
            $this->transactionTables[$kind] = true;
        }

        return $table;
    }

    /**
     * Serialize short authority/ledger changes per site. No mail or HTTP in these callbacks.
     * A booking finalizer takes capacity locks first and defers effects until commit.
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function atomic(callable $work)
    {
        if ($this->transactionConnection !== null) $this->unavailable();
        $connection = $this->connectionId();
        if ($this->db->query('START TRANSACTION') === false) $this->unavailable();
        $this->transactionConnection = $connection;
        try
        {
            $this->identity(true);
            $this->assertConnection($connection);
            $result = $work();
            $this->assertConnection($connection);
            if ($this->db->query('COMMIT') === false) $this->unavailable();
            $this->assertConnection($connection);
            return $result;
        }
        catch (Throwable $error)
        {
            $this->db->query('ROLLBACK');
            throw $error;
        }
        finally
        {
            $this->endExternalTransaction();
        }
    }

    public function beginExternalTransaction(): void
    {
        if ($this->transactionConnection !== null) $this->unavailable();
        $this->transactionConnection = $this->connectionId();
        try { $this->identity(true); }
        catch (Throwable $error)
        {
            $this->endExternalTransaction();
            throw $error;
        }
    }

    public function endExternalTransaction(): void
    {
        $this->transactionConnection = null;
        $this->transactionTables = [];
    }

    public function connectionId(): int
    {
        $id = (int) $this->db->getVar('SELECT CONNECTION_ID()');
        if ($id < 1) $this->unavailable();
        return $id;
    }

    public function assertConnection(int $expected): void
    {
        if ($this->connectionId() !== $expected) $this->unavailable();
    }

    public function digest(string $purpose, string $value): string
    {
        $identity = $this->identity();
        return hash_hmac('sha256', $purpose . "\0" . $this->site . "\0" . $identity['key_version'] . "\0" . $value,
            wp_salt('secure_auth'));
    }

    public function stableDigest(string $purpose, string $value): string
    {
        return hash_hmac('sha256', $purpose . "\0" . $this->site . "\0" . $value, wp_salt('secure_auth'));
    }

    /** @param array<mixed> $data */
    public function seal(array $data, string $purpose): string
    {
        if (!function_exists('sodium_crypto_secretbox')) $this->unavailable();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $key = $this->encryptionKey($purpose);
        return base64_encode($nonce . sodium_crypto_secretbox(self::encode($data), $nonce, $key));
    }

    /** @return array<string, mixed> */
    public function open(string $value, string $purpose): array
    {
        if (!function_exists('sodium_crypto_secretbox_open')) $this->unavailable();
        $bytes = base64_decode($value, true);
        if (!$bytes || strlen($bytes) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) $this->unavailable();
        $nonce = substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $json = sodium_crypto_secretbox_open(substr($bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $this->encryptionKey($purpose));
        if ($json === false) $this->unavailable();
        return self::decode($json);
    }

    private function encryptionKey(string $purpose): string
    {
        return hash_hmac('sha256', "DayTidy Agent Access payload\0" . $this->site . "\0" . $purpose, wp_salt('auth'), true);
    }

    /** @param array<mixed> $data */
    private static function encode(array $data): string
    {
        // WordPress validates raw SQL as ASCII for tables with mixed ASCII and UTF-8 columns.
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /** @return array<string, mixed> */
    private static function decode(string $json): array
    {
        $data = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return $data;
    }

    private function check(): void
    {
        if ($this->db->wpdb()->last_error) $this->unavailable();
    }

    private function unavailable(): void
    {
        throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }
}
