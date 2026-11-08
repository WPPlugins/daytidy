<?php
namespace DayTidy\Connect;

use DayTidy\Vendor\Webilia\Connect\Contracts\Storage;
use DayTidy\Vendor\Webilia\Connect\Contracts\ConditionalConnectionStorage;
use DayTidy\Vendor\Webilia\Connect\WordPress\WordPressStorage;

final class PendingStorage implements Storage, ConditionalConnectionStorage
{
    private WordPressStorage $storage;

    public function __construct() { $this->storage = new WordPressStorage(); }
    public function connection(): ?array { return Connection::available() ? $this->storage->connection() : null; }
    public function saveConnection(array $connection): void
    {
        if (!Connection::available()) throw new OperationException(Connection::requirementMessage());
        $this->storage->saveConnection($connection);
    }
    public function forgetConnection(): void { $this->storage->forgetConnection(); }
    public function pending(string $state): ?array { return $this->storage->pending($state); }
    public function forgetPending(string $state): void { $this->storage->forgetPending($state); }
    public function authorization(string $key): ?array { return $this->storage->authorization($key); }
    public function saveAuthorization(string $key, array $authorization): void { $this->storage->saveAuthorization($key, $authorization); }
    public function forgetAuthorization(string $key): void { $this->storage->forgetAuthorization($key); }
    public function saveConnectionIfCurrent(array $connection, ?string $expectedCredential, ?string $expectedRevision): bool
    {
        if (!Connection::available()) throw new OperationException(Connection::requirementMessage());
        return $this->storage->saveConnectionIfCurrent($connection, $expectedCredential, $expectedRevision);
    }
    public function forgetConnectionIfCurrent(string $expectedCredential, ?string $expectedRevision): bool
    {
        return $this->storage->forgetConnectionIfCurrent($expectedCredential, $expectedRevision);
    }
    public function forgetConnectionWithCredential(string $expectedCredential): bool
    {
        return $this->storage->forgetConnectionWithCredential($expectedCredential);
    }
    /** @param array<string, mixed> $pending */
    public function savePending(array $pending): void
    {
        $pending['daytidy_owner'] = get_current_user_id();
        $pending['daytidy_blog'] = get_current_blog_id();
        $this->storage->savePending($pending);
    }
}
