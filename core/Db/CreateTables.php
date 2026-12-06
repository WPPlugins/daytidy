<?php
namespace DayTidy\Db;

use DayTidy\Db as Database;
use DayTidy\AgentAccess\Store as AgentStore;
use Throwable;

class CreateTables
{
    private const VERSION = '5';
    private const VERSION_OPTION = 'daytidy_schema_version';

    /**
     * @return string[]
     */
    public static function tables(): array
    {
        return array_merge([
            'daytidy_sessions',
            'daytidy_customers',
            'daytidy_resources',
            'daytidy_resource_availability',
            'daytidy_resource_exceptions',
            'daytidy_booking_lines',
            'daytidy_booking_resources',
            'daytidy_payment_transactions',
            'daytidy_notification_delivery_logs',
            'daytidy_notification_reminder_jobs',
        ], AgentStore::tables());
    }

    public static function ensureSchema(): void
    {
        if (get_option(self::VERSION_OPTION) !== self::VERSION) self::install();
        else self::installAgentSchema();
    }

    public static function run(): void
    {
        self::install();
    }

    private static function install(): void
    {
        (new SchemaInstaller())->install(new Database());
        update_option(self::VERSION_OPTION, self::VERSION, false);
        self::installAgentSchema();
    }

    private static function installAgentSchema(): void
    {
        // Agent Access can fail closed independently of the existing booking schema.
        try { AgentStore::install(); }
        catch (Throwable $error) { /* Agent Access remains unavailable until its schema is installed. */ }
    }
}
