<?php

/**
 * Add the `expired` status to the email queue after baseline 1.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
/**
 * A scheduled guest email that no registered module sends stays pending and expires one
 * day after its send time (AMST-219 D11). The value is appended, so existing rows keep
 * their status and the column change is a metadata change.
 */
final class Migration_005_Email_Queue_Expired_Status extends AbstractMigration
{
    /** Incremental schema version. */
    public function get_version(): int
    {
        return 5;
    }
    /** Migration description. */
    public function get_description(): string
    {
        return 'Add the expired status to the email queue';
    }
    /**
     * Append the status only when the column does not list it yet, so a retry is a no-op.
     *
     * @throws \RuntimeException When inspection or DDL fails, so the version is not stamped.
     */
    public function up(): void
    {
        $wpdb = $this->wpdb;
        $table = $this->table('email_queue');
        $type = $wpdb->get_var($wpdb->prepare('SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = %s', $table, 'status'));
        if ('' !== $wpdb->last_error || null === $type) {
            throw new \RuntimeException('Could not inspect the email queue status column.');
        }
        if (\false !== \strpos((string) $type, "'expired'")) {
            return;
        }
        $result = $wpdb->query($wpdb->prepare("ALTER TABLE %i MODIFY COLUMN `status` enum('pending','sent','failed','expired') NOT NULL DEFAULT 'pending'", $table));
        if (\false === $result) {
            throw new \RuntimeException('Could not add the expired email queue status.');
        }
    }
    /** Expired rows keep their history; production rollback never narrows the column. */
    public function down(): void
    {
    }
}
