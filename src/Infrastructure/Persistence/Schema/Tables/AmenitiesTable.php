<?php

/**
 * Canonical schema for amenities (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class AmenitiesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'amenities';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'category_id', 'slug', 'name', 'normalized_name', 'icon_name', 'applicability', 'sort_order', 'is_system', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'slug', 'normalized_name', 'category_sort', 'applicability', 'system_sort');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 1;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`category_id` bigint unsigned NOT NULL,\n\t\t\t\t`slug` varchar(200) NOT NULL,\n\t\t\t\t`name` varchar(200) NOT NULL,\n\t\t\t\t`normalized_name` varchar(200) GENERATED ALWAYS AS (lower(`name`)) STORED,\n\t\t\t\t`icon_name` varchar(100) DEFAULT NULL,\n\t\t\t\t`applicability` varchar(32) NOT NULL DEFAULT 'accommodation_type',\n\t\t\t\t`sort_order` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`is_system` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `slug` (`slug`),\n\t\t\t\tUNIQUE KEY `normalized_name` (`normalized_name`),\n\t\t\t\tKEY `category_sort` (`category_id`,`sort_order`),\n\t\t\t\tKEY `applicability` (`applicability`),\n\t\t\t\tKEY `system_sort` (`is_system`,`sort_order`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`category_id`) REFERENCES %i (`id`) ON DELETE RESTRICT\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('amenities'), $this->foreign_key_name('amenities_category'), $this->table('amenity_categories'), $this->charset, $this->collation)));
    }
}
