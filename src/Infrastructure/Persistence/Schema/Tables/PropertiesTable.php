<?php

/**
 * Canonical schema for properties (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. Columns of an optional module come with it. */
final class PropertiesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'properties';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'name', 'slug', 'type', 'description', 'star_rating', 'address_line_1', 'address_line_2', 'city', 'state_province', 'postal_code', 'country_code', 'latitude', 'longitude', 'timezone', 'base_currency', 'check_in_time', 'check_out_time', 'overbooking_percent', 'settings', 'status', 'created_at', 'updated_at', 'square_enabled', 'square_test_mode', 'square_merchant_id', 'square_location_id', 'square_currency', 'square_access_token', 'square_refresh_token', 'square_token_expires_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'slug', 'status', 'country_code');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`name` varchar(200) NOT NULL,\n\t\t\t\t`slug` varchar(191) NOT NULL,\n\t\t\t\t`type` enum('hotel','vacation_rental','bnb','hostel','resort') NOT NULL,\n\t\t\t\t`description` text,\n\t\t\t\t`star_rating` tinyint unsigned DEFAULT NULL,\n\t\t\t\t`address_line_1` varchar(255) NOT NULL,\n\t\t\t\t`address_line_2` varchar(255) DEFAULT NULL,\n\t\t\t\t`city` varchar(100) NOT NULL,\n\t\t\t\t`state_province` varchar(100) DEFAULT NULL,\n\t\t\t\t`postal_code` varchar(20) DEFAULT NULL,\n\t\t\t\t`country_code` char(2) NOT NULL,\n\t\t\t\t`latitude` decimal(10,7) DEFAULT NULL,\n\t\t\t\t`longitude` decimal(10,7) DEFAULT NULL,\n\t\t\t\t`timezone` varchar(50) NOT NULL,\n\t\t\t\t`base_currency` char(3) NOT NULL,\n\t\t\t\t`check_in_time` time NOT NULL DEFAULT '15:00:00',\n\t\t\t\t`check_out_time` time NOT NULL DEFAULT '11:00:00',\n\t\t\t\t`overbooking_percent` decimal(5,2) NOT NULL DEFAULT '0.00',\n\t\t\t\t`settings` json DEFAULT NULL,\n\t\t\t\t`status` enum('active','inactive','deleted') NOT NULL DEFAULT 'active',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`square_enabled` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`square_test_mode` tinyint(1) DEFAULT NULL,\n\t\t\t\t`square_merchant_id` varchar(64) DEFAULT NULL,\n\t\t\t\t`square_location_id` varchar(64) DEFAULT NULL,\n\t\t\t\t`square_currency` char(3) DEFAULT NULL,\n\t\t\t\t`square_access_token` text,\n\t\t\t\t`square_refresh_token` text,\n\t\t\t\t`square_token_expires_at` datetime DEFAULT NULL,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `slug` (`slug`),\n\t\t\t\tKEY `status` (`status`),\n\t\t\t\tKEY `country_code` (`country_code`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('properties'), $this->charset, $this->collation)));
    }
}
