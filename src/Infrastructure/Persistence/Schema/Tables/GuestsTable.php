<?php

/**
 * Canonical schema for guests (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/**
 * Final table definition; no historical conversions.
 *
 * Every PII column (see {@see \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::NAMES}) fits the
 * hex ciphertext of its former plaintext width in 4-byte characters: 56 + 8 × former width (AMST-187).
 */
final class GuestsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'guests';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'wp_user_id', 'first_name', 'last_name', 'email', 'email_fingerprint', 'phone', 'address_line1', 'address_line2', 'city', 'residence_country_code', 'nationality_code', 'postal_code', 'language_code', 'date_of_birth', 'gender', 'notes', 'pii_encrypted', 'deleted_at', 'created_at', 'updated_at');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_guest_fingerprint', 'idx_guest_wp_user', 'idx_guest_residence_country', 'idx_guest_nationality', 'idx_guest_deleted');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 0;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`wp_user_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`first_name` varchar(856) NOT NULL,\n\t\t\t\t`last_name` varchar(856) NOT NULL,\n\t\t\t\t`email` varchar(2096) NOT NULL,\n\t\t\t\t`email_fingerprint` char(64) DEFAULT NULL,\n\t\t\t\t`phone` varchar(456) DEFAULT NULL,\n\t\t\t\t`address_line1` varchar(2096) DEFAULT NULL,\n\t\t\t\t`address_line2` varchar(2096) DEFAULT NULL,\n\t\t\t\t`city` varchar(856) DEFAULT NULL,\n\t\t\t\t`residence_country_code` char(2) DEFAULT NULL,\n\t\t\t\t`nationality_code` char(2) DEFAULT NULL,\n\t\t\t\t`postal_code` varchar(216) DEFAULT NULL,\n\t\t\t\t`language_code` varchar(136) DEFAULT NULL,\n\t\t\t\t`date_of_birth` varchar(255) DEFAULT NULL,\n\t\t\t\t`gender` varchar(255) DEFAULT NULL,\n\t\t\t\t`notes` text,\n\t\t\t\t`pii_encrypted` tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t`deleted_at` datetime DEFAULT NULL,\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_guest_fingerprint` (`email_fingerprint`),\n\t\t\t\tKEY `idx_guest_wp_user` (`wp_user_id`),\n\t\t\t\tKEY `idx_guest_residence_country` (`residence_country_code`),\n\t\t\t\tKEY `idx_guest_nationality` (`nationality_code`),\n\t\t\t\tKEY `idx_guest_deleted` (`deleted_at`)\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('guests'), $this->charset, $this->collation)));
    }
}
