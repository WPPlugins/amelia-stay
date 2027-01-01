<?php

/**
 * Canonical schema for booking_audit_log (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class BookingAuditLogTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'booking_audit_log';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'booking_id', 'property_id', 'event', 'actor_type', 'actor_id', 'payload', 'created_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'idx_audit_booking', 'idx_audit_property_event', 'idx_audit_created');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 1;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`booking_id` bigint unsigned NOT NULL,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`event` varchar(64) NOT NULL,\n\t\t\t\t`actor_type` enum('guest','admin','system') NOT NULL,\n\t\t\t\t`actor_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`payload` longtext,\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tKEY `idx_audit_booking` (`booking_id`),\n\t\t\t\tKEY `idx_audit_property_event` (`property_id`,`event`),\n\t\t\t\tKEY `idx_audit_created` (`created_at`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`booking_id`) REFERENCES %i (`id`) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('booking_audit_log'), $this->foreign_key_name('booking_audit_log_booking'), $this->table('bookings'), $this->charset, $this->collation)));
    }
}
