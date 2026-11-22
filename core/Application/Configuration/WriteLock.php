<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Db;
use Closure;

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
    public function holdForRequest(): void
    {
        $release = $this->acquire();
        if ($release) add_action('shutdown', $release, PHP_INT_MAX);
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
