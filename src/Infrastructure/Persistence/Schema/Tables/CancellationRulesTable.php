<?php

/**
 * Canonical schema for cancellation_rules (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class CancellationRulesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'cancellation_rules';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'policy_id', 'days_before_checkin', 'penalty_type', 'penalty_value');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'idx_cancellation_rules_property', 'idx_cancellation_rules_property_policy');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 2;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`policy_id` bigint unsigned NOT NULL,\n\t\t\t\t`days_before_checkin` int unsigned NOT NULL,\n\t\t\t\t`penalty_type` enum('none','percentage','nights','full') NOT NULL,\n\t\t\t\t`penalty_value` decimal(10,4) NOT NULL DEFAULT '0.0000',\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tKEY `idx_cancellation_rules_property` (`property_id`),\n\t\t\t\tKEY `idx_cancellation_rules_property_policy` (`property_id`,`policy_id`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `policy_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('cancellation_rules'), $this->foreign_key_name('cancellation_rules_property'), $this->table('properties'), $this->foreign_key_name('cancellation_rules_property_policy'), $this->table('cancellation_policies'), $this->charset, $this->collation)));
    }
}
