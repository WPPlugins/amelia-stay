<?php

/**
 * Canonical schema for cancellation_policies (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class CancellationPoliciesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'cancellation_policies';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'name', 'deposit_type', 'deposit_value', 'balance_due_days_before', 'is_default', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_amst_cancellation_policies_property_id', 'idx_cancellation_policies_property');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 1;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`name` varchar(150) NOT NULL,\n\t\t\t\t`deposit_type` enum('none','percentage','first_night','full_prepayment') NOT NULL DEFAULT 'none',\n\t\t\t\t`deposit_value` decimal(10,4) NOT NULL DEFAULT '0.0000',\n\t\t\t\t`balance_due_days_before` int unsigned DEFAULT NULL,\n\t\t\t\t`is_default` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_amst_cancellation_policies_property_id` (`property_id`,`id`),\n\t\t\t\tKEY `idx_cancellation_policies_property` (`property_id`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('cancellation_policies'), $this->foreign_key_name('cancellation_policies_property'), $this->table('properties'), $this->charset, $this->collation)));
    }
}
