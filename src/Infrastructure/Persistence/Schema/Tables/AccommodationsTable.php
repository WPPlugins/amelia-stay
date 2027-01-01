<?php

/**
 * Canonical schema for accommodations (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class AccommodationsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'accommodations';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'accommodation_type_id', 'accommodation_number', 'floor', 'housekeeping_status', 'notes', 'sort_order', 'status', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'property_accommodation_number', 'uq_accommodation_property_id', 'uq_accommodations_property_id', 'accommodation_type_id', 'property_id', 'status', 'accommodation_type_status', 'fk_amst_accommodations_property_accommodation_type');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 2;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_type_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_number` varchar(50) NOT NULL,\n\t\t\t\t`floor` varchar(20) DEFAULT NULL,\n\t\t\t\t`housekeeping_status` enum('clean','dirty','inspected') NOT NULL DEFAULT 'clean',\n\t\t\t\t`notes` text,\n\t\t\t\t`sort_order` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`status` enum('active','inactive','deleted') NOT NULL DEFAULT 'active',\n\t\t\t\t`created_at` datetime NOT NULL,\n\t\t\t\t`updated_at` datetime NOT NULL,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `property_accommodation_number` (`property_id`,`accommodation_number`),\n\t\t\t\tUNIQUE KEY `uq_accommodation_property_id` (`property_id`,`id`),\n\t\t\t\tUNIQUE KEY `uq_accommodations_property_id` (`property_id`,`id`),\n\t\t\t\tKEY `accommodation_type_id` (`accommodation_type_id`),\n\t\t\t\tKEY `property_id` (`property_id`),\n\t\t\t\tKEY `status` (`status`),\n\t\t\t\tKEY `accommodation_type_status` (`accommodation_type_id`,`status`),\n\t\t\t\tKEY `fk_amst_accommodations_property_accommodation_type` (`property_id`,`accommodation_type_id`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE RESTRICT\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('accommodations'), $this->foreign_key_name('accommodations_property'), $this->table('properties'), $this->foreign_key_name('accommodations_property_accommodation_type'), $this->table('accommodation_types'), $this->charset, $this->collation)));
    }
}
