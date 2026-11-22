<?php

namespace DayTidy\Application\Configuration;

use DayTidy\AgentAccess\Store;
use DayTidy\Application\ServiceError;
use DayTidy\Db;
use DayTidy\Posts\Offering;
use mysqli;
use Throwable;

final class Transaction
{
    private Db $db;

    public function __construct(Db $db) { $this->db = $db; }

    /**
     * @return array
     * @param array<mixed> $tables
     * @return array<mixed>
     */
    public function run(array $tables, callable $work): array
    {
        foreach ($tables as $table) Store::assertTransactional($this->db, $this->db->table($table));
        $wpdb = $this->db->wpdb();
        $handle = $wpdb->__get('dbh');
        $retries = $wpdb->__get('reconnect_retries');
        if (!$handle instanceof mysqli || !is_int($retries)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        $cache = wp_suspend_cache_addition();
        $errors = $wpdb->suppress_errors(true);
        $wpdb->__set('reconnect_retries', 0);
        wp_suspend_cache_addition(true);
        $postIds = [];
        $terms = [];
        $committing = false;
        $guarded = false;
        try
        {
            if (!$handle->begin_transaction()) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if (!$handle->savepoint('daytidy_configuration')) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $guarded = true;
            $result = $work(
                static function (int $id) use (&$postIds): void { $postIds[$id] = true; },
                static function (int $id, string $taxonomy) use (&$terms): void { $terms[$taxonomy][$id] = true; }
            );
            if ($wpdb->__get('dbh') !== $handle) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $committing = true;
            // An extension must not commit or replace the native transaction from a save hook.
            if (!$handle->release_savepoint('daytidy_configuration')) throw new ServiceError('outcome_unknown');
            if (!$handle->commit() || $wpdb->__get('dbh') !== $handle)
                throw new ServiceError('outcome_unknown');
            return $result;
        }
        catch (Throwable $error)
        {
            if ($guarded && !$committing)
            {
                try { $guarded = $handle->release_savepoint('daytidy_configuration'); }
                catch (Throwable $ignored) { $guarded = false; }

                $committing = !$guarded;
            }

            try { if (!$handle->rollback() && $guarded) $committing = true; }
            catch (Throwable $ignored) { $committing = $committing || $guarded; }

            if ($committing) throw new ServiceError('outcome_unknown');
            if ($error instanceof ServiceError) throw $error;
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }
        finally
        {
            wp_suspend_cache_addition($cache);
            $wpdb->__set('reconnect_retries', $retries);
            $wpdb->suppress_errors($errors);
            foreach ($terms as $taxonomy => $ids)
            {
                clean_term_cache(array_keys($ids), $taxonomy);
                foreach (array_keys($ids) as $termId)
                {
                    wp_cache_delete($termId, 'terms');
                    wp_cache_delete($termId, 'term_meta');
                }
            }

            foreach (array_keys($postIds) as $postId)
            {
                if ($terms) clean_object_term_cache($postId, Offering::PT);
                clean_post_cache($postId);
                wp_cache_delete($postId, 'posts');
                wp_cache_delete($postId, 'post_meta');
            }
        }
    }

    public function assertBoundary(): void
    {
        $handle = $this->db->wpdb()->__get('dbh');
        try
        {
            if (!$handle instanceof mysqli || !$handle->release_savepoint('daytidy_configuration')
                || !$handle->savepoint('daytidy_configuration')) throw new ServiceError('outcome_unknown');
        }
        catch (Throwable $error) { throw new ServiceError('outcome_unknown'); }
    }

    public function check(): void
    {
        if ($this->db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }
}
