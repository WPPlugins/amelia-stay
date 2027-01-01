<?php

/**
 * Canonical schema for accommodation_types (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class AccommodationTypesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'accommodation_types';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'name', 'slug', 'code', 'type', 'privacy', 'description', 'short_description', 'base_occupancy', 'max_occupancy', 'max_adults', 'max_children', 'size_sqm', 'bed_configurations', 'photos', 'buffer_nights_before', 'buffer_nights_after', 'overbooking_pct', 'sort_order', 'status', 'created_at', 'updated_at', 'deleted_at', 'active_slug', 'active_code');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'property_accommodation_type_pair', 'property_active_slug', 'property_active_code', 'property_id', 'status', 'idx_accommodation_types_deleted_at', 'property_status_sort');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`name` varchar(200) NOT NULL,\n\t\t\t\t`slug` varchar(200) NOT NULL,\n\t\t\t\t`code` varchar(5) DEFAULT NULL,\n\t\t\t\t`type` enum('physical','virtual') NOT NULL DEFAULT 'physical',\n\t\t\t\t`privacy` enum('private','shared') NOT NULL DEFAULT 'private',\n\t\t\t\t`description` text,\n\t\t\t\t`short_description` varchar(500) DEFAULT NULL,\n\t\t\t\t`base_occupancy` tinyint unsigned NOT NULL,\n\t\t\t\t`max_occupancy` tinyint unsigned NOT NULL,\n\t\t\t\t`max_adults` tinyint unsigned NOT NULL,\n\t\t\t\t`max_children` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`size_sqm` decimal(7,2) DEFAULT NULL,\n\t\t\t\t`bed_configurations` json NOT NULL,\n\t\t\t\t`photos` json DEFAULT NULL,\n\t\t\t\t`buffer_nights_before` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`buffer_nights_after` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`overbooking_pct` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`sort_order` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`status` enum('active','inactive','deleted') NOT NULL DEFAULT 'active',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`deleted_at` datetime DEFAULT NULL,\n\t\t\t\t`active_slug` varchar(200) GENERATED ALWAYS AS ((case when (`deleted_at` is null) then `slug` else NULL end)) STORED,\n\t\t\t\t`active_code` varchar(5) GENERATED ALWAYS AS ((case when (`deleted_at` is null) then `code` else NULL end)) STORED,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `property_accommodation_type_pair` (`property_id`,`id`),\n\t\t\t\tUNIQUE KEY `property_active_slug` (`property_id`,`active_slug`),\n\t\t\t\tUNIQUE KEY `property_active_code` (`property_id`,`active_code`),\n\t\t\t\tKEY `property_id` (`property_id`),\n\t\t\t\tKEY `status` (`status`),\n\t\t\t\tKEY `idx_accommodation_types_deleted_at` (`deleted_at`),\n\t\t\t\tKEY `property_status_sort` (`property_id`,`status`,`sort_order`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('accommodation_types'), $this->charset, $this->collation)));
    }
}
