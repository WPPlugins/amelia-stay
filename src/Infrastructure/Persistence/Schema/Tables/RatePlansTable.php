<?php

/**
 * Canonical schema for rate_plans (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class RatePlansTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'rate_plans';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'parent_rate_plan_id', 'name', 'slug', 'description', 'pricing_model', 'is_public', 'cancellation_policy_id', 'derivation_type', 'derivation_value', 'cost_floor', 'cascade_stop_sell', 'min_advance_hours', 'dow_adjustment', 'sort_order', 'status', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_rate_plan_property_id', 'property_slug', 'property_id', 'parent_rate_plan_id', 'property_status_sort', 'fk_amst_rate_plans_cancellation_policy');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 1;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`parent_rate_plan_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`name` varchar(200) NOT NULL,\n\t\t\t\t`slug` varchar(200) NOT NULL,\n\t\t\t\t`description` text,\n\t\t\t\t`pricing_model` enum('per_accommodation','per_occupancy','per_person') NOT NULL DEFAULT 'per_accommodation',\n\t\t\t\t`is_public` tinyint(1) NOT NULL DEFAULT '1',\n\t\t\t\t`cancellation_policy_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`derivation_type` enum('percentage','fixed') DEFAULT NULL,\n\t\t\t\t`derivation_value` decimal(12,2) DEFAULT NULL,\n\t\t\t\t`cost_floor` decimal(12,2) DEFAULT NULL,\n\t\t\t\t`cascade_stop_sell` tinyint(1) NOT NULL DEFAULT '1',\n\t\t\t\t`min_advance_hours` smallint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`dow_adjustment` json DEFAULT NULL,\n\t\t\t\t`sort_order` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`status` enum('active','inactive','deleted') NOT NULL DEFAULT 'active',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_rate_plan_property_id` (`property_id`,`id`),\n\t\t\t\tUNIQUE KEY `property_slug` (`property_id`,`slug`),\n\t\t\t\tKEY `property_id` (`property_id`),\n\t\t\t\tKEY `parent_rate_plan_id` (`parent_rate_plan_id`),\n\t\t\t\tKEY `property_status_sort` (`property_id`,`status`,`sort_order`),\n\t\t\t\tKEY `fk_amst_rate_plans_cancellation_policy` (`cancellation_policy_id`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`cancellation_policy_id`) REFERENCES %i (`id`) ON DELETE RESTRICT\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('rate_plans'), $this->foreign_key_name('rate_plans_cancellation_policy'), $this->table('cancellation_policies'), $this->charset, $this->collation)));
    }
}
