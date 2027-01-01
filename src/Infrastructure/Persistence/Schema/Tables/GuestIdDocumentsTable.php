<?php

/**
 * Document table definition owned by migration 9.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

/** Separate from the frozen canonical baseline. */
final class GuestIdDocumentsTable
{
    /**
     * Create the table with the same engine and character set as guests.
     *
     * @param object $wpdb Blog connection.
     * @param string $table Prefixed table name.
     * @param string $guests Parent table.
     * @param string $constraint Prefix-specific foreign key name.
     * @throws \RuntimeException When DDL fails.
     */
    public static function create(object $wpdb, string $table, string $guests, string $constraint): void
    {
        $charset = '' !== $wpdb->charset ? $wpdb->charset : 'utf8mb4';
        $collation = '' !== $wpdb->collate ? $wpdb->collate : (string) $wpdb->get_var($wpdb->prepare('SELECT DEFAULT_COLLATE_NAME FROM information_schema.CHARACTER_SETS WHERE CHARACTER_SET_NAME = %s', $charset));
        $result = $wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t  id bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t  guest_id bigint unsigned NOT NULL,\n\t\t\t\t  type varchar(20) NOT NULL,\n\t\t\t\t  number varchar(376) NOT NULL,\n\t\t\t\t  issuing_country_code char(2) NOT NULL,\n\t\t\t\t  pii_encrypted tinyint(1) NOT NULL DEFAULT '0',\n\t\t\t\t  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t  PRIMARY KEY (id),\n\t\t\t\t  UNIQUE KEY uq_guest_id_document_type (guest_id, type),\n\t\t\t\t  CONSTRAINT %i FOREIGN KEY (guest_id)\n\t\t\t\t    REFERENCES %i (id) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $table, $constraint, $guests, $charset, $collation));
        if (\false === $result) {
            throw new \RuntimeException('Could not create guest ID documents.');
        }
    }
}
