<?php

/**
 * Canonical schema for ical_blocks (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/**
 * Blocked dates of rooms and accommodation types, created by staff in the calendar or imported by an
 * earlier version. The name and the columns stay as they were created; Migration_013 makes the import
 * columns optional. Final table definition; no historical conversions.
 */
final class IcalBlocksTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'ical_blocks';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'feed_id', 'accommodation_type_id', 'accommodation_id', 'uid', 'external_check_in', 'external_check_out', 'last_seen_at', 'missing_since', 'created_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_ical_blocks_feed_uid', 'idx_ical_blocks_property', 'idx_ical_blocks_accommodation_type', 'fk_amst_ical_blocks_accommodation_type', 'idx_ical_blocks_feed_missing', 'idx_ical_blocks_accommodation');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 3;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare('CREATE TABLE %i (
				`id` bigint unsigned NOT NULL AUTO_INCREMENT,
				`property_id` bigint unsigned NOT NULL,
				`feed_id` bigint unsigned NOT NULL,
				`accommodation_type_id` bigint unsigned NOT NULL,
				`accommodation_id` bigint unsigned DEFAULT NULL,
				`uid` varchar(255) NOT NULL,
				`external_check_in` date NOT NULL,
				`external_check_out` date NOT NULL,
				`last_seen_at` datetime NOT NULL,
				`missing_since` datetime DEFAULT NULL,
				`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uq_ical_blocks_feed_uid` (`feed_id`,`uid`),
				KEY `idx_ical_blocks_property` (`property_id`),
				KEY `idx_ical_blocks_accommodation_type` (`accommodation_type_id`),
				KEY `fk_amst_ical_blocks_accommodation_type` (`property_id`,`accommodation_type_id`),
				KEY `idx_ical_blocks_feed_missing` (`feed_id`,`missing_since`),
				KEY `idx_ical_blocks_accommodation` (`property_id`,`accommodation_id`),
				CONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_id`) REFERENCES %i (`property_id`, `id`) ON DELETE RESTRICT,
				CONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE,
				CONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE
				) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i', $this->table('ical_blocks'), $this->foreign_key_name('ical_blocks_accommodation'), $this->table('accommodations'), $this->foreign_key_name('ical_blocks_accommodation_type'), $this->table('accommodation_types'), $this->foreign_key_name('ical_blocks_property'), $this->table('properties'), $this->charset, $this->collation)));
    }
}
