<?php

/**
 * Canonical schema for amenity_categories (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class AmenityCategoriesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'amenity_categories';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'slug', 'name', 'icon_name', 'sort_order', 'is_system', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'slug', 'system_sort');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`slug` varchar(200) NOT NULL,\n\t\t\t\t`name` varchar(200) NOT NULL,\n\t\t\t\t`icon_name` varchar(100) DEFAULT NULL,\n\t\t\t\t`sort_order` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`is_system` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `slug` (`slug`),\n\t\t\t\tKEY `system_sort` (`is_system`,`sort_order`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('amenity_categories'), $this->charset, $this->collation)));
    }
}
