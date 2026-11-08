<?php
namespace DayTidy\Db;

use DayTidy\Db as Database;

class CreateTables
{
    private const VERSION = '1';
    private const VERSION_OPTION = 'daytidy_schema_version';

    /**
     * @return string[]
     */
    public static function tables(): array
    {
        return [
            'daytidy_sessions',
            'daytidy_customers',
            'daytidy_resources',
            'daytidy_resource_availability',
            'daytidy_resource_exceptions',
            'daytidy_booking_lines',
            'daytidy_payment_transactions',
            'daytidy_notification_delivery_logs',
            'daytidy_notification_reminder_jobs',
        ];
    }

    public static function ensureSchema(): void
    {
        if (get_option(self::VERSION_OPTION) === self::VERSION) return;

        self::install();
    }

    public static function run(): void
    {
        self::install();
    }

    private static function install(): void
    {
        (new SchemaInstaller())->install(new Database());
        update_option(self::VERSION_OPTION, self::VERSION, false);
    }
}
