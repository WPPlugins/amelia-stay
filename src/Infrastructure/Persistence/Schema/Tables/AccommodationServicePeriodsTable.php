<?php

/**
 * Canonical schema for accommodation_service_periods (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class AccommodationServicePeriodsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'accommodation_service_periods';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'accommodation_id', 'service_status', 'reason', 'notes', 'start_date', 'end_date', 'created_by', 'deleted_at', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'idx_service_period_property_dates', 'idx_service_period_property_accommodation', 'idx_service_period_accommodation_dates', 'idx_service_period_status_dates', 'idx_service_period_deleted');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 3;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_id` bigint unsigned NOT NULL,\n\t\t\t\t`service_status` enum('out_of_order','out_of_service') NOT NULL,\n\t\t\t\t`reason` enum('owner_block','maintenance','damage','renovation','other') NOT NULL,\n\t\t\t\t`notes` text,\n\t\t\t\t`start_date` date NOT NULL,\n\t\t\t\t`end_date` date DEFAULT NULL,\n\t\t\t\t`created_by` bigint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`deleted_at` datetime DEFAULT NULL,\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tKEY `idx_service_period_property_dates` (`property_id`,`start_date`,`end_date`),\n\t\t\t\tKEY `idx_service_period_property_accommodation` (`property_id`,`accommodation_id`),\n\t\t\t\tKEY `idx_service_period_accommodation_dates` (`accommodation_id`,`start_date`,`end_date`),\n\t\t\t\tKEY `idx_service_period_status_dates` (`service_status`,`start_date`,`end_date`),\n\t\t\t\tKEY `idx_service_period_deleted` (`deleted_at`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`accommodation_id`) REFERENCES %i (`id`) ON DELETE CASCADE,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('accommodation_service_periods'), $this->foreign_key_name('service_period_accommodation'), $this->table('accommodations'), $this->foreign_key_name('service_period_property'), $this->table('properties'), $this->foreign_key_name('service_period_property_accommodation'), $this->table('accommodations'), $this->charset, $this->collation)));
    }
}
