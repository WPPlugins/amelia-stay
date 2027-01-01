<?php

/**
 * Canonical schema for rate_plan_setups (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class RatePlanSetupsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'rate_plan_setups';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('property_id', 'rate_plan_id', 'version', 'status', 'coverage', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare('CREATE TABLE %i (
				`property_id` bigint unsigned NOT NULL,
				`rate_plan_id` bigint unsigned NOT NULL,
				`version` bigint unsigned NOT NULL,
				`status` varchar(20) NOT NULL,
				`coverage` longtext,
				`updated_at` datetime NOT NULL,
				PRIMARY KEY (`property_id`,`rate_plan_id`)
				) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i', $this->table('rate_plan_setups'), $this->charset, $this->collation)));
    }
}
