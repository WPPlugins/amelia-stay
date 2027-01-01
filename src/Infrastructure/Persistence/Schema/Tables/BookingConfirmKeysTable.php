<?php

/**
 * Canonical schema for booking confirmation keys (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class BookingConfirmKeysTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'booking_confirm_keys';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'idempotency_key', 'request_hash', 'claim_token', 'booking_id', 'status', 'response_status', 'response', 'created_at', 'completed_at', 'expires_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_confirm_idempotency_key', 'idx_confirm_key_expires');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`idempotency_key` char(36) NOT NULL,\n\t\t\t\t`request_hash` char(64) NOT NULL,\n\t\t\t\t`claim_token` char(32) NOT NULL,\n\t\t\t\t`booking_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`status` varchar(16) NOT NULL DEFAULT 'in_progress',\n\t\t\t\t`response_status` smallint unsigned DEFAULT NULL,\n\t\t\t\t`response` longtext DEFAULT NULL,\n\t\t\t\t`created_at` datetime NOT NULL,\n\t\t\t\t`completed_at` datetime DEFAULT NULL,\n\t\t\t\t`expires_at` datetime NOT NULL,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_confirm_idempotency_key` (`idempotency_key`),\n\t\t\t\tKEY `idx_confirm_key_expires` (`expires_at`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table(self::NAME), $this->charset, $this->collation)));
    }
}
