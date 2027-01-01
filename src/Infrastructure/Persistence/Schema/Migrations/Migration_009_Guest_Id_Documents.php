<?php

/**
 * Create portfolio guest ID documents.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\Tables\GuestIdDocumentsTable;
use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
/** One document per guest and type. */
final class Migration_009_Guest_Id_Documents extends AbstractMigration
{
    /** Schema version. */
    public function get_version(): int
    {
        return 9;
    }
    /** Migration purpose. */
    public function get_description(): string
    {
        return 'Store guest ID documents';
    }
    /**
     * Create the child table on upgrade or fresh install.
     *
     * @throws \RuntimeException On inspection or creation failure.
     */
    public function up(): void
    {
        $wpdb = $this->wpdb;
        $table = $this->table('guest_id_documents');
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
        if ('' !== $wpdb->last_error) {
            throw new \RuntimeException('Could not inspect guest ID documents.');
        }
        if (null !== $found) {
            return;
        }
        GuestIdDocumentsTable::create($wpdb, $table, $this->table('guests'), $this->foreign_key_name('guest_id_documents_guest'));
    }
    /** Remove all documents. */
    public function down(): void
    {
        $this->drop_table('guest_id_documents');
    }
}
