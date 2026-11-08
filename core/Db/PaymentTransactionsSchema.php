<?php
namespace DayTidy\Db;

use DayTidy\Db as Database;

class PaymentTransactionsSchema
{
    public function install(Database $db): void
    {
        $schema = new Schema($db);
        $table = $db->table('daytidy_payment_transactions');
        $charset_collate = $db->charsetCollate();

        $transactions = "CREATE TABLE `$table` (
          `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
          `booking_id` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
          `ref_id` VARCHAR(191) NOT NULL DEFAULT '',
          `gateway` VARCHAR(64) NOT NULL DEFAULT '',
          `gateway_name` VARCHAR(191) NOT NULL DEFAULT '',
          `gateway_ref_id` VARCHAR(191) NOT NULL DEFAULT '',
          `idempotency_key` VARCHAR(191) NULL DEFAULT NULL,
          `event_type` VARCHAR(64) NOT NULL DEFAULT '',
          `status` VARCHAR(32) NOT NULL DEFAULT '',
          `amount` DECIMAL(18,6) NOT NULL DEFAULT 0.000000,
          `payable_amount` DECIMAL(18,6) NOT NULL DEFAULT 0.000000,
          `currency` VARCHAR(10) NOT NULL DEFAULT '',
          `coupon_codes` TEXT NULL DEFAULT NULL,
          `context` LONGTEXT NULL DEFAULT NULL,
          `created_at` DATETIME NOT NULL,
          PRIMARY KEY (id),
          UNIQUE KEY `idempotency_key` (`idempotency_key`),
          KEY `booking_id` (`booking_id`),
          KEY `ref_id` (`ref_id`),
          KEY `gateway_ref` (`gateway`,`gateway_ref_id`),
          KEY `status` (`status`),
          KEY `created_at` (`created_at`)
        ) $charset_collate;";

        $schema->dbDelta($transactions, 'creating payment transactions table');
        $schema->assertTableExists($table, 'creating payment transactions table');
        $schema->assertColumnsExist($table, [
            'id',
            'booking_id',
            'ref_id',
            'gateway',
            'gateway_name',
            'gateway_ref_id',
            'idempotency_key',
            'event_type',
            'status',
            'amount',
            'payable_amount',
            'currency',
            'coupon_codes',
            'context',
            'created_at',
        ], 'creating payment transactions table');
        $schema->assertIndexesExist($table, [
            'PRIMARY',
            'idempotency_key',
            'booking_id',
            'ref_id',
            'gateway_ref',
            'status',
            'created_at',
        ], 'creating payment transactions table');
    }
}
