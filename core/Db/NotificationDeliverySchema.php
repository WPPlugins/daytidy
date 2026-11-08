<?php
namespace DayTidy\Db;

use DayTidy\Db as Database;

class NotificationDeliverySchema
{
    public function install(Database $db): void
    {
        $schema = new Schema($db);
        $charset_collate = $db->charsetCollate();

        $logs_table = $db->table('daytidy_notification_delivery_logs');
        $logs = "CREATE TABLE `$logs_table` (
          `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
          `notification_id` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
          `booking_id` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
          `trigger_key` VARCHAR(64) NOT NULL DEFAULT '',
          `recipient_context` VARCHAR(64) NOT NULL DEFAULT '',
          `recipient_email` VARCHAR(191) NOT NULL DEFAULT '',
          `recipient_name` VARCHAR(191) NOT NULL DEFAULT '',
          `recipient_snapshot` LONGTEXT NULL DEFAULT NULL,
          `subject` TEXT NULL DEFAULT NULL,
          `body` LONGTEXT NULL DEFAULT NULL,
          `status` VARCHAR(20) NOT NULL DEFAULT '',
          `source` VARCHAR(20) NOT NULL DEFAULT '',
          `attempt` INT(10) UNSIGNED NOT NULL DEFAULT 1,
          `parent_log_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `error_message` TEXT NULL DEFAULT NULL,
          `created_at` DATETIME NOT NULL,
          `updated_at` DATETIME NOT NULL,
          PRIMARY KEY (id),
          KEY `notification_id` (`notification_id`),
          KEY `booking_id` (`booking_id`),
          KEY `trigger_key` (`trigger_key`),
          KEY `recipient_email` (`recipient_email`),
          KEY `status` (`status`),
          KEY `source` (`source`),
          KEY `parent_log_id` (`parent_log_id`),
          KEY `created_at` (`created_at`)
        ) $charset_collate;";

        $schema->dbDelta($logs, 'creating notification delivery logs table');
        $schema->assertTableExists($logs_table, 'creating notification delivery logs table');
        $schema->assertColumnsExist($logs_table, [
            'id',
            'notification_id',
            'booking_id',
            'trigger_key',
            'recipient_context',
            'recipient_email',
            'recipient_name',
            'recipient_snapshot',
            'subject',
            'body',
            'status',
            'source',
            'attempt',
            'parent_log_id',
            'error_message',
            'created_at',
            'updated_at',
        ], 'creating notification delivery logs table');
        $schema->assertIndexesExist($logs_table, [
            'PRIMARY',
            'notification_id',
            'booking_id',
            'trigger_key',
            'recipient_email',
            'status',
            'source',
            'parent_log_id',
            'created_at',
        ], 'creating notification delivery logs table');

        $jobs_table = $db->table('daytidy_notification_reminder_jobs');
        $jobs = "CREATE TABLE `$jobs_table` (
          `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
          `notification_id` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
          `booking_id` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
          `trigger_key` VARCHAR(64) NOT NULL DEFAULT '',
          `recipient_context` VARCHAR(64) NOT NULL DEFAULT '',
          `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
          `due_at` DATETIME NOT NULL,
          `session_starts_at` DATETIME NOT NULL,
          `attempts` INT(10) UNSIGNED NOT NULL DEFAULT 0,
          `delivery_log_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
          `last_error` TEXT NULL DEFAULT NULL,
          `created_at` DATETIME NOT NULL,
          `updated_at` DATETIME NOT NULL,
          PRIMARY KEY (id),
          UNIQUE KEY `job_unique` (`notification_id`,`booking_id`,`recipient_context`),
          KEY `notification_id` (`notification_id`),
          KEY `booking_id` (`booking_id`),
          KEY `status_due` (`status`,`due_at`),
          KEY `delivery_log_id` (`delivery_log_id`),
          KEY `created_at` (`created_at`)
        ) $charset_collate;";

        $schema->dbDelta($jobs, 'creating notification reminder jobs table');
        $schema->assertTableExists($jobs_table, 'creating notification reminder jobs table');
        $schema->assertColumnsExist($jobs_table, [
            'id',
            'notification_id',
            'booking_id',
            'trigger_key',
            'recipient_context',
            'status',
            'due_at',
            'session_starts_at',
            'attempts',
            'delivery_log_id',
            'last_error',
            'created_at',
            'updated_at',
        ], 'creating notification reminder jobs table');
        $schema->assertIndexesExist($jobs_table, [
            'PRIMARY',
            'job_unique',
            'notification_id',
            'booking_id',
            'status_due',
            'delivery_log_id',
            'created_at',
        ], 'creating notification reminder jobs table');
    }
}
