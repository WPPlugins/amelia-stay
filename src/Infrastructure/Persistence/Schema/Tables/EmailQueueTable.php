<?php

/**
 * Canonical schema for email_queue (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class EmailQueueTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'email_queue';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'booking_id', 'property_id', 'template_key', 'recipient', 'merge_fields', 'scheduled_at', 'sent_at', 'attempts', 'status', 'error_message', 'created_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'idx_queue_due', 'idx_queue_property', 'idx_queue_booking');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`booking_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`template_key` varchar(100) NOT NULL,\n\t\t\t\t`recipient` varchar(255) NOT NULL,\n\t\t\t\t`merge_fields` json NOT NULL,\n\t\t\t\t`scheduled_at` datetime NOT NULL,\n\t\t\t\t`sent_at` datetime DEFAULT NULL,\n\t\t\t\t`attempts` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`status` enum('pending','sent','failed') NOT NULL DEFAULT 'pending',\n\t\t\t\t`error_message` text,\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tKEY `idx_queue_due` (`status`,`scheduled_at`),\n\t\t\t\tKEY `idx_queue_property` (`property_id`),\n\t\t\t\tKEY `idx_queue_booking` (`booking_id`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('email_queue'), $this->charset, $this->collation)));
    }
}
