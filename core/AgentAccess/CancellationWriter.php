<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\Booking;
use DayTidy\Booking\Cancellation;
use DayTidy\Booking\StateService;
use DayTidy\Config;
use DayTidy\Db;
use mysqli;
use Throwable;

final class CancellationWriter
{
    private Store $store;

    public function __construct(Store $store)
    {
        $this->store = $store;
    }

    /**
     * The authorization callback locks the caller's live authority and returns the canonical cancellation context.
     * @param callable():void $beginWrite
     * @param callable(Db):array<string, mixed> $authorize
     * @param callable(?string):void $complete
     * @return list<callable():void>
     */
    public function commit(int $id, bool $lockLines, callable $beginWrite, callable $authorize, callable $complete): array
    {
        $db = $this->store->database();
        return (new Cancellation())->withBookingLock($db, $id,
            fn(): array => $this->write($db, $id, $lockLines, $beginWrite, $authorize, $complete));
    }

    /** @return array<mixed> */
    private function write(Db $db, int $id, bool $lockLines, callable $beginWrite, callable $authorize, callable $complete): array
    {
        $wpdb = $db->wpdb();
        foreach ([$wpdb->posts, $wpdb->postmeta, $db->table('daytidy_booking_lines')] as $table)
            Store::assertTransactional($db, $table);

        $connection = $this->store->connectionId();
        $beginWrite();
        $this->store->assertConnection($connection);
        // Use wpdb's backward-compatibility accessors for its connection settings.
        $handle = $wpdb->__get('dbh');
        $previousRetries = $wpdb->__get('reconnect_retries');
        if (!$handle instanceof mysqli || !is_int($previousRetries))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        // wpdb otherwise retries an interrupted statement on a new, autocommitting connection.
        $wpdb->__set('reconnect_retries', 0);
        $restoreCache = wp_suspend_cache_addition();
        wp_suspend_cache_addition(true);
        $started = false;
        try
        {
            if ($db->query('START TRANSACTION') === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $started = true;
            $this->store->assertConnection($connection);
            // Lock the records before re-reading authority and the approved state.
            $post = $db->query($db->prepare("SELECT ID FROM $wpdb->posts WHERE ID=%d FOR UPDATE", $id));
            if ($post === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if (!$post) throw new ServiceError(ServiceError::NOT_FOUND);
            if ($db->query($db->prepare("SELECT meta_id FROM $wpdb->postmeta WHERE post_id=%d FOR UPDATE", $id)) === false)
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if ($lockLines && $db->query($db->prepare(
                'SELECT id FROM #__daytidy_booking_lines WHERE booking_post_id=%d FOR UPDATE', $id
            )) === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            wp_cache_delete($id, 'posts');
            wp_cache_delete($id, 'post_meta');
            $context = $authorize($db);
            $paymentBefore = $lockLines ? (new StateService())->status($id, StateService::DIMENSION_PAYMENT) : null;
            $effects = [];
            $defer = static function (callable $effect) use (&$effects): void
            {
                $effects[] = $effect;
            };
            $booking = new Booking(Config::general());
            if (!$booking->cancel($id, $context, $defer)) throw new ServiceError(ServiceError::INVALID_STATE);

            $this->store->assertConnection($connection);
            $complete($paymentBefore);
            if ($db->query('COMMIT') === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $started = false;
            $this->store->assertConnection($connection);
            return $effects;
        }
        catch (Throwable $error)
        {
            // Avoid a wpdb reconnect or fatal error while rolling back a lost connection.
            if ($started)
            {
                try { $handle->rollback(); }
                catch (Throwable $ignored) { /* The write marker remains for reconciliation. */ }
            }

            throw $error;
        }
        finally
        {
            $this->store->endExternalTransaction();
            wp_suspend_cache_addition($restoreCache);
            $wpdb->__set('reconnect_retries', $previousRetries);
            wp_cache_delete($id, 'post_meta');
        }
    }
}
