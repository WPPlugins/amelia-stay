<?php

/**
 * Canonical schema for charge_rules (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class ChargeRulesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'charge_rules';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'kind', 'internal_name', 'public_title', 'code', 'charge_type', 'rate_percent', 'percentage_base', 'amount_cents', 'adult_amount_cents', 'child_amount_cents', 'applies_to_adults', 'applies_to_children', 'applies_to_all_accommodation_types', 'starts_at', 'ends_at', 'is_inclusive', 'is_compound', 'sort_order', 'exemption_min_nights', 'max_nights_charged', 'is_active', 'created_at', 'updated_at', 'deleted_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_charge_rules_property_id', 'idx_charge_rules_property', 'idx_charge_rules_property_sort', 'idx_charge_rules_deleted_at', 'idx_charge_rules_kind', 'idx_charge_rules_type');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 1;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`kind` enum('tax','fee') NOT NULL DEFAULT 'tax',\n\t\t\t\t`internal_name` varchar(150) NOT NULL,\n\t\t\t\t`public_title` varchar(150) NOT NULL,\n\t\t\t\t`code` varchar(80) DEFAULT NULL,\n\t\t\t\t`charge_type` enum('percentage_of_accommodation','flat_per_booking','flat_per_person','flat_per_person_per_night','flat_per_accommodation_night','flat_per_accommodation') NOT NULL,\n\t\t\t\t`rate_percent` decimal(10,6) DEFAULT NULL,\n\t\t\t\t`percentage_base` enum('gross_accommodation','net_accommodation') NOT NULL DEFAULT 'gross_accommodation',\n\t\t\t\t`amount_cents` bigint unsigned DEFAULT NULL,\n\t\t\t\t`adult_amount_cents` bigint unsigned DEFAULT NULL,\n\t\t\t\t`child_amount_cents` bigint unsigned DEFAULT NULL,\n\t\t\t\t`applies_to_adults` tinyint(1) NOT NULL DEFAULT '1',\n\t\t\t\t`applies_to_children` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`applies_to_all_accommodation_types` tinyint(1) NOT NULL DEFAULT '1',\n\t\t\t\t`starts_at` date DEFAULT NULL,\n\t\t\t\t`ends_at` date DEFAULT NULL,\n\t\t\t\t`is_inclusive` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`is_compound` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`sort_order` smallint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`exemption_min_nights` int unsigned DEFAULT NULL,\n\t\t\t\t`max_nights_charged` int unsigned DEFAULT NULL,\n\t\t\t\t`is_active` tinyint(1) NOT NULL DEFAULT '1',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`deleted_at` datetime DEFAULT NULL,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_charge_rules_property_id` (`property_id`,`id`),\n\t\t\t\tKEY `idx_charge_rules_property` (`property_id`),\n\t\t\t\tKEY `idx_charge_rules_property_sort` (`property_id`,`sort_order`),\n\t\t\t\tKEY `idx_charge_rules_deleted_at` (`deleted_at`),\n\t\t\t\tKEY `idx_charge_rules_kind` (`kind`),\n\t\t\t\tKEY `idx_charge_rules_type` (`charge_type`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('charge_rules'), $this->foreign_key_name('charge_rules_property'), $this->table('properties'), $this->charset, $this->collation)));
    }
}
