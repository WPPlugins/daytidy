<?php
namespace DayTidy\Connect;

use DayTidy\Vendor\Webilia\Connect\Client;
use DayTidy\Vendor\Webilia\Connect\WordPress\ConnectionStatus;
use DayTidy\Vendor\Webilia\Connect\WordPress\WordPressStorage;
use RuntimeException;
use Throwable;

final class Connection
{
    private static ?Client $client = null;

    public static function available(): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return extension_loaded('openssl') && function_exists('openssl_encrypt') && function_exists('openssl_decrypt')
            && !array_intersect(['openssl_encrypt', 'openssl_decrypt'], $disabled);
    }

    public static function requirementMessage(): string
    {
        return __('Webilia Connect requires the PHP OpenSSL extension with encryption and decryption enabled. Ask your hosting provider to enable it. DayTidy Free and independent license codes remain available.', 'daytidy');
    }

    public static function client(): Client
    {
        if (!self::$client) self::$client = new Client(new HttpClient(), new PendingStorage(), 'https://api.webilia.com', get_site_url());
        return self::$client;
    }

    /** @return array{connection: array<string, mixed>, option_name: string, fingerprint: string}|null */
    public static function announcementConnection(): ?array
    {
        if (!self::available() || !method_exists(WordPressStorage::class, 'connectionSnapshot')) return null;
        return (new WordPressStorage())->connectionSnapshot();
    }

    /** @phpstan-impure */
    public static function connected(): bool
    {
        try { return self::client()->isConnected(); }
        catch (Throwable $e) { return false; }
    }

    public static function url(string $tab = 'connect'): string
    {
        return admin_url('admin.php?page=daytidy-connect&tab=' . ($tab === 'licenses' ? 'licenses' : 'connect'));
    }

    public static function account(): string
    {
        try
        {
            $account = get_transient('daytidy_connect_account');
            if (!is_array($account) || ($account['fingerprint'] ?? '') !== self::fingerprint() || !self::connected()) return '';
            return (string) ($account['masked'] ?? '');
        }
        catch (Throwable $e) { return ''; }
    }

    public static function fingerprint(): string
    {
        $connection = self::client()->connection();
        if (!$connection || !$connection->active()) return '';
        $payload = $connection->payload();
        return hash('sha256', serialize([$connection->id(), $connection->credential(), $payload['connection_revision'] ?? '', $payload['authorization_cache_generation'] ?? '', get_site_url()]));
    }

    public static function begin(): string
    {
        Permissions::enforce();
        if (!self::available()) throw new OperationException(self::requirementMessage());
        if (self::connected()) return self::url();
        return self::client()->begin(Product::BROKER, get_site_url(), admin_url('admin-post.php?action=daytidy_connect_callback'));
    }

    public static function complete(string $code, string $state): void
    {
        Permissions::enforce();
        if (!self::available()) throw new OperationException(self::requirementMessage());
        $pending = (new PendingStorage())->pending($state);
        if (!$pending || ($pending['integration'] ?? '') !== Product::BROKER
            || (int) ($pending['daytidy_owner'] ?? 0) !== get_current_user_id()
            || (int) ($pending['daytidy_blog'] ?? 0) !== get_current_blog_id())
        {
            throw new RuntimeException('Invalid callback ownership.');
        }

        self::client()->complete($code, $state);
        ConnectionStatus::clearCache();
        Authorization::clear();
        Authorization::resolve(true);
    }

    public static function disconnect(): void
    {
        Permissions::enforce();
        if (!self::available()) throw new OperationException(self::requirementMessage());
        self::client()->disconnect();
        delete_transient('daytidy_connect_account');
        ConnectionStatus::clearCache();
        Authorization::clear();
    }
}
