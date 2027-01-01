<?php

/**
 * Canonical schema for charge_rule_accommodation_types (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class ChargeRuleAccommodationTypesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'charge_rule_accommodation_types';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('property_id', 'charge_rule_id', 'accommodation_type_id');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'idx_charge_rule_accommodation_types_accommodation_type');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 3;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare('CREATE TABLE %i (
				`property_id` bigint unsigned NOT NULL,
				`charge_rule_id` bigint unsigned NOT NULL,
				`accommodation_type_id` bigint unsigned NOT NULL,
				PRIMARY KEY (`property_id`,`charge_rule_id`,`accommodation_type_id`),
				KEY `idx_charge_rule_accommodation_types_accommodation_type` (`property_id`,`accommodation_type_id`),
				CONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE,
				CONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE,
				CONSTRAINT %i FOREIGN KEY (`property_id`, `charge_rule_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE
				) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i', $this->table('charge_rule_accommodation_types'), $this->foreign_key_name('charge_rule_accommodation_types_accommodation_type'), $this->table('accommodation_types'), $this->foreign_key_name('charge_rule_accommodation_types_property'), $this->table('properties'), $this->foreign_key_name('charge_rule_accommodation_types_rule'), $this->table('charge_rules'), $this->charset, $this->collation)));
    }
}
