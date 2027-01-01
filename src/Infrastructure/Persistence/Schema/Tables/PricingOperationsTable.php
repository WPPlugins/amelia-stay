<?php

/**
 * Canonical schema for pricing_operations (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class PricingOperationsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'pricing_operations';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'operation_id', 'request_hash', 'actor_id', 'source', 'created_at', 'response', 'change_count');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'property_operation', 'property_time');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`operation_id` varchar(64) NOT NULL,\n\t\t\t\t`request_hash` varchar(64) NOT NULL DEFAULT '',\n\t\t\t\t`actor_id` bigint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`source` varchar(64) NOT NULL,\n\t\t\t\t`created_at` datetime NOT NULL,\n\t\t\t\t`response` longtext,\n\t\t\t\t`change_count` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `property_operation` (`property_id`,`operation_id`),\n\t\t\t\tKEY `property_time` (`property_id`,`created_at`,`id`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('pricing_operations'), $this->charset, $this->collation)));
    }
}
