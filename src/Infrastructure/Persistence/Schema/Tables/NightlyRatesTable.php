<?php

/**
 * Canonical schema for nightly_rates (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class NightlyRatesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'nightly_rates';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'rate_plan_id', 'accommodation_type_id', 'date', 'amount_cents', 'amount_adjusted_cents', 'currency', 'is_override', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'rate_accommodation_date', 'property_id', 'accommodation_type_date', 'rate_plan_date_range', 'idx_pricing_property_date');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`rate_plan_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_type_id` bigint unsigned NOT NULL,\n\t\t\t\t`date` date NOT NULL,\n\t\t\t\t`amount_cents` bigint unsigned NOT NULL,\n\t\t\t\t`amount_adjusted_cents` bigint unsigned NOT NULL,\n\t\t\t\t`currency` char(3) NOT NULL,\n\t\t\t\t`is_override` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `rate_accommodation_date` (`rate_plan_id`,`accommodation_type_id`,`date`),\n\t\t\t\tKEY `property_id` (`property_id`),\n\t\t\t\tKEY `accommodation_type_date` (`accommodation_type_id`,`date`),\n\t\t\t\tKEY `rate_plan_date_range` (`rate_plan_id`,`date`),\n\t\t\t\tKEY `idx_pricing_property_date` (`property_id`,`date`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('nightly_rates'), $this->charset, $this->collation)));
    }
}
