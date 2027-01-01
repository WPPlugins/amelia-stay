<?php

/**
 * Canonical schema for payments (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class PaymentsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'payments';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'booking_id', 'property_id', 'kind', 'parent_payment_id', 'gateway', 'method', 'gateway_transaction_id', 'idempotency_key', 'gateway_charge_id', 'reference', 'gateway_refund_id', 'status', 'type', 'amount_cents', 'refunded_amount_cents', 'retained_amount_cents', 'settlement_reason', 'currency', 'recorded_by', 'note', 'received_at', 'transaction_at', 'voided_at', 'voided_by', 'void_reason', 'created_at', 'updated_at', 'deleted_at', 'due_date');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_payment_gateway_transaction', 'uq_payment_idempotency_key', 'idx_booking_id', 'idx_status', 'idx_booking_status', 'idx_property_id', 'idx_payment_parent', 'idx_payment_ledger', 'idx_payment_transaction_at');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`booking_id` bigint unsigned NOT NULL,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`kind` varchar(16) NOT NULL DEFAULT 'payment',\n\t\t\t\t`parent_payment_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`gateway` varchar(32) NOT NULL DEFAULT 'stripe',\n\t\t\t\t`method` varchar(32) NOT NULL DEFAULT 'card',\n\t\t\t\t`gateway_transaction_id` varchar(255) DEFAULT NULL,\n\t\t\t\t`idempotency_key` varchar(255) DEFAULT NULL,\n\t\t\t\t`gateway_charge_id` varchar(255) DEFAULT NULL,\n\t\t\t\t`reference` varchar(255) DEFAULT NULL,\n\t\t\t\t`gateway_refund_id` varchar(255) DEFAULT NULL,\n\t\t\t\t`status` varchar(50) NOT NULL DEFAULT 'pending',\n\t\t\t\t`type` varchar(50) NOT NULL,\n\t\t\t\t`amount_cents` int unsigned NOT NULL,\n\t\t\t\t`refunded_amount_cents` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`retained_amount_cents` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`settlement_reason` varchar(32) NOT NULL DEFAULT 'none',\n\t\t\t\t`currency` char(3) NOT NULL DEFAULT 'usd',\n\t\t\t\t`recorded_by` bigint unsigned DEFAULT NULL,\n\t\t\t\t`note` text,\n\t\t\t\t`received_at` datetime DEFAULT NULL,\n\t\t\t\t`transaction_at` datetime DEFAULT NULL,\n\t\t\t\t`voided_at` datetime DEFAULT NULL,\n\t\t\t\t`voided_by` bigint unsigned DEFAULT NULL,\n\t\t\t\t`void_reason` text,\n\t\t\t\t`created_at` datetime NOT NULL,\n\t\t\t\t`updated_at` datetime NOT NULL,\n\t\t\t\t`deleted_at` datetime DEFAULT NULL,\n\t\t\t\t`due_date` date DEFAULT NULL,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_payment_gateway_transaction` (`gateway_transaction_id`),\n\t\t\t\tUNIQUE KEY `uq_payment_idempotency_key` (`idempotency_key`),\n\t\t\t\tKEY `idx_booking_id` (`booking_id`),\n\t\t\t\tKEY `idx_status` (`status`),\n\t\t\t\tKEY `idx_booking_status` (`booking_id`,`status`),\n\t\t\t\tKEY `idx_property_id` (`property_id`),\n\t\t\t\tKEY `idx_payment_parent` (`parent_payment_id`),\n\t\t\t\tKEY `idx_payment_ledger` (`property_id`,`kind`,`status`),\n\t\t\t\tKEY `idx_payment_transaction_at` (`property_id`,`transaction_at`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('payments'), $this->charset, $this->collation)));
    }
}
