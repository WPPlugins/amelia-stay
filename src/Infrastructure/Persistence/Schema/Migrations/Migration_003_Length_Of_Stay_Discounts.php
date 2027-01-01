<?php

/**
 * Add booking-time snapshots of length-of-stay discounts after baseline 1.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
/**
 * Each column is checked separately so interrupted DDL can be retried. The setting of a rate plan is no
 * part of a booking: its column comes with the module that offers it (ModuleSchemaManager).
 */
final class Migration_003_Length_Of_Stay_Discounts extends AbstractMigration
{
    /** Incremental schema version. */
    public function get_version(): int
    {
        return 3;
    }
    /** Migration description. */
    public function get_description(): string
    {
        return 'Add length-of-stay discount snapshots';
    }
    /** Add fields without altering any existing price or booking total. */
    public function up(): void
    {
        $wpdb = $this->wpdb;
        if ($this->column_missing('bookings', 'los_discount_cents')) {
            $this->assert_added($wpdb->query($wpdb->prepare("ALTER TABLE %i ADD COLUMN los_discount_cents int unsigned DEFAULT '0'", $this->table('bookings'))));
        }
        if ($this->column_missing('bookings', 'los_discount_snapshot')) {
            $this->assert_added($wpdb->query($wpdb->prepare('ALTER TABLE %i ADD COLUMN los_discount_snapshot longtext', $this->table('bookings'))));
        }
    }
    /** Retain frozen financial history; production rollback never deletes snapshots. */
    public function down(): void
    {
    }
    /**
     * Check one column independently to permit retry after partial DDL.
     *
     * @param string $name Short table name.
     * @param string $column Column identifier.
     * @throws \RuntimeException When inspection fails.
     */
    private function column_missing(string $name, string $column): bool
    {
        $wpdb = $this->wpdb;
        $existing = $wpdb->get_var($wpdb->prepare('SHOW COLUMNS FROM %i WHERE Field = %s', $this->table($name), $column));
        if ('' !== $wpdb->last_error) {
            throw new \RuntimeException('Could not inspect length-of-stay schema columns.');
        }
        return null === $existing;
    }
    /**
     * DDL failures must prevent version stamping.
     *
     * @param int|bool $result Query result.
     * @throws \RuntimeException When ALTER fails.
     */
    private function assert_added($result): void
    {
        if (\false === $result) {
            throw new \RuntimeException('Could not add length-of-stay schema column.');
        }
    }
}
