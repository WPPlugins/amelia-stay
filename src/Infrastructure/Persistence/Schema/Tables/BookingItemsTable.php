<?php

/**
 * Canonical schema for booking_items (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class BookingItemsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'booking_items';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'booking_id', 'stay_date', 'rate_amount_cents', 'rate_plan_id');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_item_booking_date', 'idx_item_booking', 'idx_item_property', 'fk_amst_booking_items_rate_plan');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 2;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare('CREATE TABLE %i (
				`id` bigint unsigned NOT NULL AUTO_INCREMENT,
				`property_id` bigint unsigned NOT NULL,
				`booking_id` bigint unsigned NOT NULL,
				`stay_date` date NOT NULL,
				`rate_amount_cents` int unsigned NOT NULL,
				`rate_plan_id` bigint unsigned DEFAULT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uq_item_booking_date` (`property_id`,`booking_id`,`stay_date`),
				KEY `idx_item_booking` (`booking_id`),
				KEY `idx_item_property` (`property_id`),
				KEY `fk_amst_booking_items_rate_plan` (`rate_plan_id`),
				CONSTRAINT %i FOREIGN KEY (`booking_id`) REFERENCES %i (`id`) ON DELETE CASCADE,
				CONSTRAINT %i FOREIGN KEY (`rate_plan_id`) REFERENCES %i (`id`) ON DELETE SET NULL
				) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i', $this->table('booking_items'), $this->foreign_key_name('booking_items_booking'), $this->table('bookings'), $this->foreign_key_name('booking_items_rate_plan'), $this->table('rate_plans'), $this->charset, $this->collation)));
    }
}
