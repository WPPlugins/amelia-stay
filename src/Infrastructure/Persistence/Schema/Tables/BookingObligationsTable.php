<?php

/**
 * Canonical schema for booking obligations (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class BookingObligationsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'booking_obligations';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'booking_id', 'kind', 'amount_cents', 'currency', 'idempotency_key', 'settlement', 'recorded_by', 'created_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_obligation_idempotency_key', 'idx_obligation_booking', 'idx_obligation_report');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 1;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare('CREATE TABLE %i (
				`id` bigint unsigned NOT NULL AUTO_INCREMENT,
				`property_id` bigint unsigned NOT NULL,
				`booking_id` bigint unsigned NOT NULL,
				`kind` varchar(32) NOT NULL,
				`amount_cents` int unsigned NOT NULL,
				`currency` char(3) NOT NULL,
				`idempotency_key` varchar(64) NOT NULL,
				`settlement` longtext NOT NULL,
				`recorded_by` bigint unsigned DEFAULT NULL,
				`created_at` datetime NOT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uq_obligation_idempotency_key` (`idempotency_key`),
				KEY `idx_obligation_booking` (`property_id`,`booking_id`),
				KEY `idx_obligation_report` (`property_id`,`kind`,`created_at`),
				CONSTRAINT %i FOREIGN KEY (`property_id`, `booking_id`) REFERENCES %i (`property_id`, `id`) ON DELETE RESTRICT
				) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i', $this->table(self::NAME), $this->foreign_key_name('obligation_booking'), $this->table('bookings'), $this->charset, $this->collation)));
    }
}
