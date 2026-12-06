<?php
namespace DayTidy\Db;

use DayTidy\Db as Database;

class SchemaInstaller
{
    public function install(Database $db): void
    {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $schema = new Schema($db);
        $charset_collate = $db->charsetCollate();

        $table = $db->table('daytidy_sessions');
        $sessions = "CREATE TABLE `$table` (
          `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `offering_id` INT(11) NOT NULL,
          `starts_at` DATETIME NOT NULL,
          `ends_at` DATETIME NOT NULL,
          `starts_at_utc` DATETIME NOT NULL,
          `ends_at_utc` DATETIME NOT NULL,
          `data` TEXT,
          `visible` TINYINT UNSIGNED NOT NULL DEFAULT 1,
          PRIMARY KEY (id),
          UNIQUE KEY `unique_key` (`offering_id`,`starts_at`),
          KEY `offering_id` (`offering_id`),
          KEY `search_index` (`offering_id`,`starts_at`,`ends_at`,`visible`),
          KEY `view_start_index` (`visible`,`starts_at_utc`,`id`,`ends_at_utc`),
          KEY `view_end_index` (`visible`,`ends_at_utc`,`id`,`starts_at_utc`),
          KEY `view_offering_start_index` (`offering_id`,`visible`,`starts_at_utc`,`id`,`ends_at_utc`),
          KEY `view_offering_end_index` (`offering_id`,`visible`,`ends_at_utc`,`id`,`starts_at_utc`)
        ) $charset_collate;";

        $schema->dbDelta($sessions, 'creating sessions table');
        $schema->assertTableExists($table, 'creating sessions table');
        $this->assertSessionsSchema($schema, $table);

        $table = $db->table('daytidy_customers');
        $customers = [
            "CREATE TABLE `$table` (
              `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
              `first_name` VARCHAR(255) NOT NULL,
              `last_name` VARCHAR(255) NOT NULL,
              `email` VARCHAR(127) NOT NULL,
              `params` TEXT NULL DEFAULT NULL,
              `created_at` datetime DEFAULT NULL,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              UNIQUE KEY `email` (`email`)
            ) $charset_collate;",
            "ALTER TABLE `$table` AUTO_INCREMENT=10000000;",
        ];

        $schema->dbDelta($customers, 'creating customers table');
        $schema->assertTableExists($table, 'creating customers table');
        $this->assertCustomersSchema($schema, $table);

        $table = $db->table('daytidy_resources');
        $resources = "CREATE TABLE `$table` (
          `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `name` VARCHAR(255) NOT NULL,
          `description` TEXT NULL DEFAULT NULL,
          `type` VARCHAR(32) NOT NULL DEFAULT 'generic',
          `scope` VARCHAR(32) NOT NULL DEFAULT 'global',
          `offering_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `owner_user_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `wp_user_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `image_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `timezone` VARCHAR(64) NULL DEFAULT NULL,
          `capacity` INT(10) UNSIGNED NOT NULL DEFAULT 1,
          `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
          `data` LONGTEXT NULL DEFAULT NULL,
          `created_at` DATETIME DEFAULT NULL,
          `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          KEY `type` (`type`),
          KEY `scope` (`scope`),
          KEY `offering_id` (`offering_id`),
          KEY `owner_user_id` (`owner_user_id`),
          KEY `active` (`active`),
          KEY `scope_offering` (`scope`,`offering_id`),
          KEY `wp_user_id` (`wp_user_id`)
        ) $charset_collate;";

        $schema->dbDelta($resources, 'creating resources table');
        $schema->assertTableExists($table, 'creating resources table');
        $this->assertResourcesSchema($schema, $table);

        $table = $db->table('daytidy_resource_availability');
        $resource_availability = "CREATE TABLE `$table` (
          `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `resource_id` INT(11) UNSIGNED NOT NULL,
          `weekday` CHAR(2) NOT NULL,
          `starts_at` TIME NOT NULL,
          `ends_at` TIME NOT NULL,
          `capacity` INT(10) UNSIGNED NULL DEFAULT NULL,
          `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
          `data` LONGTEXT NULL DEFAULT NULL,
          PRIMARY KEY (id),
          KEY `resource_id` (`resource_id`),
          KEY `resource_weekday` (`resource_id`,`weekday`,`active`),
          KEY `resource_time` (`resource_id`,`starts_at`,`ends_at`)
        ) $charset_collate;";

        $schema->dbDelta($resource_availability, 'creating resource availability table');
        $schema->assertTableExists($table, 'creating resource availability table');
        $this->assertResourceAvailabilitySchema($schema, $table);

        $table = $db->table('daytidy_resource_exceptions');
        $resource_exceptions = "CREATE TABLE `$table` (
          `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `resource_id` INT(11) UNSIGNED NOT NULL,
          `starts_at` DATETIME NOT NULL,
          `ends_at` DATETIME NOT NULL,
          `type` VARCHAR(32) NOT NULL DEFAULT 'unavailable',
          `reason` VARCHAR(255) NULL DEFAULT NULL,
          `capacity` INT(10) UNSIGNED NULL DEFAULT NULL,
          `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
          `data` LONGTEXT NULL DEFAULT NULL,
          PRIMARY KEY (id),
          KEY `resource_id` (`resource_id`),
          KEY `resource_range` (`resource_id`,`starts_at`,`ends_at`,`active`),
          KEY `type` (`type`)
        ) $charset_collate;";

        $schema->dbDelta($resource_exceptions, 'creating resource exceptions table');
        $schema->assertTableExists($table, 'creating resource exceptions table');
        $this->assertResourceExceptionsSchema($schema, $table);

        $table = $db->table('daytidy_booking_lines');
        $booking_lines = "CREATE TABLE `$table` (
          `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `booking_post_id` INT(11) UNSIGNED NOT NULL,
          `customer_id` INT(10) UNSIGNED NULL DEFAULT NULL,
          `offering_id` INT(11) UNSIGNED NOT NULL,
          `session_starts_at` DATETIME NOT NULL,
          `session_ends_at` DATETIME NOT NULL,
          `session_visible_starts_at` DATETIME NULL DEFAULT NULL,
          `session_visible_ends_at` DATETIME NULL DEFAULT NULL,
          `option_id` INT(11) UNSIGNED NOT NULL,
          `appointment_id` VARCHAR(64) NULL DEFAULT NULL,
          `resource_id` INT(11) UNSIGNED NULL DEFAULT NULL,
          `quantity` INT(10) UNSIGNED NOT NULL DEFAULT 0,
          `capacity_units` INT(10) UNSIGNED NOT NULL DEFAULT 0,
          `resource_units` INT(10) UNSIGNED NOT NULL DEFAULT 0,
          `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
          `booking_status` VARCHAR(32) NOT NULL DEFAULT 'pending',
          `payment_status` VARCHAR(32) NOT NULL DEFAULT 'unpaid',
          `reserves_capacity` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
          `hold_until` BIGINT UNSIGNED NOT NULL DEFAULT 0,
          PRIMARY KEY (id),
          KEY `option_search` (`offering_id`,`option_id`,`session_starts_at`,`status`,`reserves_capacity`),
          KEY `booking_status` (`booking_status`),
          KEY `payment_status` (`payment_status`),
          UNIQUE KEY `booking_appointment` (`booking_post_id`,`appointment_id`),
          KEY `booking_session_option` (`booking_post_id`,`session_starts_at`,`option_id`),
          KEY `booking_post_id` (`booking_post_id`),
          KEY `customer_id` (`customer_id`),
          KEY `resource_id` (`resource_id`),
          KEY `resource_time` (`resource_id`,`session_starts_at`,`session_ends_at`),
          KEY `visible_session_time` (`session_visible_starts_at`)
        ) $charset_collate;";

        $schema->dbDelta($booking_lines, 'creating booking lines table');
        $schema->assertTableExists($table, 'creating booking lines table');
        $this->assertBookingLinesSchema($schema, $table);

        $table = $db->table('daytidy_booking_resources');
        $schema->dbDelta("CREATE TABLE `$table` (
          `line_id` INT(11) UNSIGNED NOT NULL,
          `resource_id` INT(11) UNSIGNED NOT NULL,
          PRIMARY KEY (line_id,resource_id),
          KEY resource_line (resource_id,line_id)
        ) ENGINE=InnoDB $charset_collate;", 'creating supplemental booking resource table');
        $schema->assertColumnsExist($table, ['line_id', 'resource_id'], 'verifying supplemental booking resource table');
        $schema->assertIndexesExist($table, ['PRIMARY', 'resource_line'], 'verifying supplemental booking resource table');

        (new PaymentTransactionsSchema())->install($db);
        (new NotificationDeliverySchema())->install($db);
    }

    private function assertSessionsSchema(Schema $schema, string $table): void
    {
        $schema->assertColumnsExist($table, [
            'id',
            'offering_id',
            'starts_at',
            'ends_at',
            'starts_at_utc',
            'ends_at_utc',
            'data',
            'visible',
        ], 'verifying sessions table');

        $schema->assertIndexesExist($table, [
            'PRIMARY',
            'unique_key',
            'offering_id',
            'search_index',
            'view_start_index',
            'view_end_index',
            'view_offering_start_index',
            'view_offering_end_index',
        ], 'verifying sessions table');
    }

    private function assertCustomersSchema(Schema $schema, string $table): void
    {
        $schema->assertColumnsExist($table, [
            'id',
            'first_name',
            'last_name',
            'email',
            'params',
            'created_at',
            'updated_at',
        ], 'verifying customers table');

        $schema->assertIndexesExist($table, [
            'PRIMARY',
            'email',
        ], 'verifying customers table');
    }

    private function assertResourcesSchema(Schema $schema, string $table): void
    {
        $schema->assertColumnsExist($table, [
            'id',
            'name',
            'description',
            'type',
            'scope',
            'offering_id',
            'owner_user_id',
            'wp_user_id',
            'image_id',
            'timezone',
            'capacity',
            'active',
            'data',
            'created_at',
            'updated_at',
        ], 'verifying resources table');

        $schema->assertIndexesExist($table, [
            'PRIMARY',
            'type',
            'scope',
            'offering_id',
            'owner_user_id',
            'active',
            'scope_offering',
            'wp_user_id',
        ], 'verifying resources table');
    }

    private function assertResourceAvailabilitySchema(Schema $schema, string $table): void
    {
        $schema->assertColumnsExist($table, [
            'id',
            'resource_id',
            'weekday',
            'starts_at',
            'ends_at',
            'capacity',
            'active',
            'data',
        ], 'verifying resource availability table');

        $schema->assertIndexesExist($table, [
            'PRIMARY',
            'resource_id',
            'resource_weekday',
            'resource_time',
        ], 'verifying resource availability table');
    }

    private function assertResourceExceptionsSchema(Schema $schema, string $table): void
    {
        $schema->assertColumnsExist($table, [
            'id',
            'resource_id',
            'starts_at',
            'ends_at',
            'type',
            'reason',
            'capacity',
            'active',
            'data',
        ], 'verifying resource exceptions table');

        $schema->assertIndexesExist($table, [
            'PRIMARY',
            'resource_id',
            'resource_range',
            'type',
        ], 'verifying resource exceptions table');
    }

    private function assertBookingLinesSchema(Schema $schema, string $table): void
    {
        $schema->assertColumnsExist($table, [
            'id',
            'booking_post_id',
            'customer_id',
            'offering_id',
            'session_starts_at',
            'session_ends_at',
            'session_visible_starts_at',
            'session_visible_ends_at',
            'option_id',
            'appointment_id',
            'resource_id',
            'quantity',
            'capacity_units',
            'resource_units',
            'status',
            'booking_status',
            'payment_status',
            'reserves_capacity',
            'hold_until',
        ], 'verifying booking lines table');

        $schema->assertIndexesExist($table, [
            'PRIMARY',
            'option_search',
            'booking_status',
            'payment_status',
            'booking_session_option',
            'booking_appointment',
            'booking_post_id',
            'customer_id',
            'resource_id',
            'resource_time',
            'visible_session_time',
        ], 'verifying booking lines table');
    }
}
