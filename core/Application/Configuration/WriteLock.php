<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\CapacityLocks;
use DayTidy\Db;
use Closure;
use Throwable;

/** Serializes configuration saves in one site's canonical admin and command entry points. */
final class WriteLock
{
    private Db $db;
    /** @var array<mixed> */
    private static array $held = [];

    public function __construct(?Db $db = null) { $this->db = $db ?? new Db(); }

    /**
     * @template T
     * @param callable():T $work
     * @return T
     */
    public function run(callable $work)
    {
        $release = $this->acquire();
        try { return $work(); }
        finally { if ($release) $release(); }
    }

    /** The classic editor also writes core post fields before its save_post hooks. */
    public function holdForRequest(?callable $validate = null): void
    {
        $release = $this->acquire();
        try
        {
            if ($validate) $validate();
        }
        catch (Throwable $error)
        {
            if ($release) $release();
            throw $error;
        }

        if ($release) add_action('shutdown', $release, PHP_INT_MAX);
    }

    /** Hold both locks through WordPress's post update and metabox hooks. */
    public function holdOfferingForRequest(int $id, ?callable $validate = null): void
    {
        $this->holdForRequest(function () use ($id, $validate): void
        {
            if ($validate) $validate();
            $finish = $this->lockOffering($id);
            add_action('shutdown', $finish, PHP_INT_MAX - 1);
        });
    }

    /** Acquire the capacity lock while the caller holds the configuration lock. */
    public function lockOffering(int $id): Closure
    {
        $locks = new CapacityLocks($this->db);
        if (!$locks->acquireOffering($id)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        try { EditorRevision::advanceBookingMarker($id); }
        catch (Throwable $error)
        {
            $locks->release();
            throw $error;
        }

        return static function () use ($id, $locks): void
        {
            // A draft may read the offering while WordPress is saving its data.
            try { EditorRevision::advanceBookingMarker($id); }
            finally { $locks->release(); }
        };
    }

    private function acquire(): ?Closure
    {
        $key = 'daytidy_config_' . sha1($this->db->wpdb()->prefix);
        $connection = (int) $this->db->getVar('SELECT CONNECTION_ID()');
        if (!$connection) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if ((self::$held[$key] ?? null) === $connection) return null;

        if ((int) $this->db->getVar($this->db->prepare('SELECT GET_LOCK(%s, 5)', $key)) !== 1)
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        self::$held[$key] = $connection;

        return function () use ($key): void
        {
            unset(self::$held[$key]);
            $this->db->getVar($this->db->prepare('SELECT RELEASE_LOCK(%s)', $key));
        };
    }
}
