<?php

/**
 * Canonical schema for restrictions (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class RestrictionsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'restrictions';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'accommodation_type_id', 'rate_plan_id', 'stay_date', 'min_los', 'max_los', 'cta', 'ctd', 'stop_sell', 'created_at', 'updated_at', 'rate_plan_uid');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_restriction', 'idx_restriction_property_date', 'idx_restriction_accommodation_type_date', 'rate_plan_id', 'fk_amst_restrictions_accommodation_type', 'fk_amst_restrictions_rate_plan');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 3;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_type_id` bigint unsigned NOT NULL,\n\t\t\t\t`rate_plan_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`stay_date` date NOT NULL,\n\t\t\t\t`min_los` tinyint unsigned DEFAULT NULL,\n\t\t\t\t`max_los` tinyint unsigned DEFAULT NULL,\n\t\t\t\t`cta` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`ctd` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`stop_sell` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`rate_plan_uid` bigint unsigned GENERATED ALWAYS AS (coalesce(`rate_plan_id`,0)) STORED,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_restriction` (`accommodation_type_id`,`stay_date`,`rate_plan_uid`),\n\t\t\t\tKEY `idx_restriction_property_date` (`property_id`,`stay_date`),\n\t\t\t\tKEY `idx_restriction_accommodation_type_date` (`accommodation_type_id`,`stay_date`),\n\t\t\t\tKEY `rate_plan_id` (`rate_plan_id`),\n\t\t\t\tKEY `fk_amst_restrictions_accommodation_type` (`property_id`,`accommodation_type_id`),\n\t\t\t\tKEY `fk_amst_restrictions_rate_plan` (`property_id`,`rate_plan_id`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE RESTRICT,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `rate_plan_id`) REFERENCES %i (`property_id`, `id`) ON DELETE RESTRICT\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('restrictions'), $this->foreign_key_name('restrictions_accommodation_type'), $this->table('accommodation_types'), $this->foreign_key_name('restrictions_property'), $this->table('properties'), $this->foreign_key_name('restrictions_rate_plan'), $this->table('rate_plans'), $this->charset, $this->collation)));
    }
}
