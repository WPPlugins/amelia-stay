<?php

/**
 * Canonical schema for booking_locks (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class BookingLocksTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'booking_locks';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'accommodation_type_id', 'check_in', 'check_out', 'expires_at', 'created_at', 'session_token', 'booking_id', 'rate_plan_id');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'idx_lock_accommodation_type_dates', 'idx_lock_expires', 'idx_lock_property', 'idx_lock_booking', 'idx_lock_session', 'fk_amst_booking_locks_accommodation_type');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 2;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_type_id` bigint unsigned NOT NULL,\n\t\t\t\t`check_in` date NOT NULL,\n\t\t\t\t`check_out` date NOT NULL,\n\t\t\t\t`expires_at` datetime NOT NULL,\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`session_token` varchar(64) NOT NULL DEFAULT '',\n\t\t\t\t`booking_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`rate_plan_id` bigint unsigned DEFAULT NULL,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tKEY `idx_lock_accommodation_type_dates` (`accommodation_type_id`,`check_in`,`check_out`),\n\t\t\t\tKEY `idx_lock_expires` (`expires_at`),\n\t\t\t\tKEY `idx_lock_property` (`property_id`),\n\t\t\t\tKEY `idx_lock_booking` (`booking_id`),\n\t\t\t\tKEY `idx_lock_session` (`session_token`),\n\t\t\t\tKEY `fk_amst_booking_locks_accommodation_type` (`property_id`,`accommodation_type_id`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('booking_locks'), $this->foreign_key_name('booking_locks_accommodation_type'), $this->table('accommodation_types'), $this->foreign_key_name('booking_locks_property'), $this->table('properties'), $this->charset, $this->collation)));
    }
}
