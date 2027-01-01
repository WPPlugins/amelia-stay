<?php

/**
 * Let the blocks table hold blocks that staff create, not only imported ones.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
use AmeliaStay\Infrastructure\Persistence\Schema\BlocksTableShape;
use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
/**
 * `feed_id`, `uid` and `last_seen_at` become optional, so a block without a calendar connection
 * can be stored, and every block gains `source`, `notes`, `created_by` and `updated_at`.
 * Existing rows keep every value; they are marked `ical` because a connection imported them.
 *
 * Each step first reads the current structure and changes only what is still missing or different, so
 * a run that stopped between two statements can be retried. The final columns, the unique event key
 * and the foreign keys are verified before the version is stamped; what cannot be repaired without
 * losing data fails with the name of the part to repair, and the next request tries again. The calendar sync reconciliation transient is cleared so the add-on that owns sync
 * schedules its connections again against the new table shape.
 */
final class Migration_013_Ordinary_Blocks extends AbstractMigration
{
    /** Schema version. */
    public function get_version(): int
    {
        return 13;
    }
    /** Migration purpose. */
    public function get_description(): string
    {
        return 'Store blocks without a calendar connection';
    }
    /**
     * Apply only the missing changes, then verify the result.
     *
     * @throws \RuntimeException On inspection, DDL or verification failure.
     */
    public function up(): void
    {
        $shape = new BlocksTableShape($this->wpdb, $this->prefix);
        $this->change_columns($shape->wrong_columns());
        if (!$shape->has_event_key()) {
            $this->add_event_key($shape->event_key_name_is_taken());
        }
        foreach ($shape->missing_foreign_keys() as $name) {
            $this->assert_changed($this->add_foreign_key($name), 'foreign key ' . $name);
        }
        $this->verify($shape);
        \delete_transient(CalendarSyncStorage::RECONCILED_TRANSIENT);
    }
    /**
     * Remove only the added columns. The optional columns stay optional: rows without a
     * connection may exist by then and would not fit the older shape.
     *
     * @throws \RuntimeException On inspection or DDL failure.
     */
    public function down(): void
    {
        $wpdb = $this->wpdb;
        $missing = (new BlocksTableShape($wpdb, $this->prefix))->wrong_columns();
        foreach (array('source', 'notes', 'created_by', 'updated_at') as $name) {
            if ('missing' !== ($missing[$name] ?? '')) {
                $this->assert_changed($wpdb->query($wpdb->prepare('ALTER TABLE %i DROP COLUMN %i', $this->table('ical_blocks'), $name)), 'column ' . $name);
            }
        }
    }
    /**
     * Add the missing columns and change those that differ.
     *
     * @param array<string,string> $wrong State by column name.
     * @throws \RuntimeException When a column cannot be changed without losing data or DDL fails.
     */
    private function change_columns(array $wrong): void
    {
        // Report before the first change.
        foreach ($wrong as $name => $state) {
            $this->assert_changed('unexpected' !== $state, 'column ' . $name);
        }
        foreach ($wrong as $name => $state) {
            $this->assert_changed('missing' === $state ? $this->add_column($name) : $this->modify_column($name), 'column ' . $name);
        }
    }
    /**
     * Add a column of this release. The older columns are never added: their values would be lost data.
     *
     * @param string $name Column name.
     * @return int|bool Query result; false also when the column belongs to an older release.
     */
    private function add_column(string $name)
    {
        $wpdb = $this->wpdb;
        $table = $this->table('ical_blocks');
        switch ($name) {
            case 'source':
                return $wpdb->query($wpdb->prepare("ALTER TABLE %i ADD COLUMN `source` enum('manual','ical') NOT NULL DEFAULT 'ical'", $table));
            case 'notes':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD COLUMN `notes` text DEFAULT NULL', $table));
            case 'created_by':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD COLUMN `created_by` bigint unsigned NOT NULL DEFAULT 0', $table));
            case 'updated_at':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD COLUMN `updated_at` datetime DEFAULT NULL', $table));
            default:
                return \false;
        }
    }
    /**
     * Give a column its definition.
     *
     * @param string $name Column name.
     * @return int|bool Query result.
     */
    private function modify_column(string $name)
    {
        $wpdb = $this->wpdb;
        $table = $this->table('ical_blocks');
        switch ($name) {
            case 'feed_id':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY COLUMN `feed_id` bigint unsigned DEFAULT NULL', $table));
            case 'uid':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY COLUMN `uid` varchar(255) DEFAULT NULL', $table));
            case 'last_seen_at':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY COLUMN `last_seen_at` datetime DEFAULT NULL', $table));
            case 'source':
                return $wpdb->query($wpdb->prepare("ALTER TABLE %i MODIFY COLUMN `source` enum('manual','ical') NOT NULL DEFAULT 'ical'", $table));
            case 'notes':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY COLUMN `notes` text DEFAULT NULL', $table));
            case 'created_by':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY COLUMN `created_by` bigint unsigned NOT NULL DEFAULT 0', $table));
            case 'updated_at':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i MODIFY COLUMN `updated_at` datetime DEFAULT NULL', $table));
            default:
                return \false;
        }
    }
    /**
     * Add the unique key of an imported event.
     *
     * @param bool $replace Whether an index of another shape has its name.
     * @throws \RuntimeException When an event is stored twice or DDL fails.
     */
    private function add_event_key(bool $replace): void
    {
        $wpdb = $this->wpdb;
        $table = $this->table('ical_blocks');
        $twice = $wpdb->get_var($wpdb->prepare('SELECT feed_id FROM %i WHERE feed_id IS NOT NULL AND uid IS NOT NULL GROUP BY feed_id, uid HAVING COUNT(*) > 1 LIMIT 1', $table));
        $this->assert_changed(null === $twice && '' === (string) $wpdb->last_error, 'unique key (feed_id, uid): the table holds an event twice');
        $this->assert_changed($replace ? $wpdb->query($wpdb->prepare('ALTER TABLE %i DROP INDEX `uq_ical_blocks_feed_uid`, ADD UNIQUE KEY `uq_ical_blocks_feed_uid` (`feed_id`,`uid`)', $table)) : $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD UNIQUE KEY `uq_ical_blocks_feed_uid` (`feed_id`,`uid`)', $table)), 'unique key (feed_id, uid)');
    }
    /**
     * Add a missing foreign key; it fails while rows refer to a deleted parent.
     *
     * @param string $name Key of the required foreign key.
     * @return int|bool Query result.
     */
    private function add_foreign_key(string $name)
    {
        $wpdb = $this->wpdb;
        $table = $this->table('ical_blocks');
        $constraint = $this->foreign_key_name('ical_blocks_' . $name);
        switch ($name) {
            case 'accommodation':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD CONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_id`) REFERENCES %i (`property_id`, `id`) ON DELETE RESTRICT', $table, $constraint, $this->table('accommodations')));
            case 'accommodation_type':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD CONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE', $table, $constraint, $this->table('accommodation_types')));
            case 'feed':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD CONSTRAINT %i FOREIGN KEY (`feed_id`) REFERENCES %i (`id`) ON DELETE CASCADE', $table, $constraint, $this->table('ical_feeds')));
            case 'property':
                return $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD CONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE', $table, $constraint, $this->table('properties')));
            default:
                return \false;
        }
    }
    /**
     * Fail before the version is stamped when the table does not have the required structure.
     *
     * @param BlocksTableShape $shape Stored structure.
     * @throws \RuntimeException When a part is missing or different.
     */
    private function verify(BlocksTableShape $shape): void
    {
        foreach (\array_keys($shape->wrong_columns()) as $name) {
            $this->assert_changed(\false, 'column ' . $name);
        }
        $this->assert_changed($shape->has_event_key(), 'unique key (feed_id, uid)');
        foreach ($shape->missing_foreign_keys() as $name) {
            $this->assert_changed(\false, 'foreign key ' . $name);
        }
    }
    /**
     * Name the part of the table that needs a repair.
     *
     * @param int|bool $result Query or comparison result.
     * @param string   $part Column, index or foreign key.
     * @throws \RuntimeException When the change failed.
     */
    private function assert_changed($result, string $part): void
    {
        if (\false === $result) {
            throw new \RuntimeException(\esc_html('The table ' . $this->table('ical_blocks') . ' needs a repair: ' . $part . '.'));
        }
    }
}
