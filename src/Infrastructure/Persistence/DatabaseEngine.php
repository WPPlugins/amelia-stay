<?php

/**
 * Tells which database engine is behind the wpdb connection.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress can run on SQLite through the official SQLite Database Integration plugin, for example
 * in WordPress Playground. That layer translates MySQL statements but reports a MySQL version and
 * has no isolation levels, no named locks, no JSON_TABLE and no unique keys on generated columns.
 */
final class DatabaseEngine
{
    /**
     * Whether the connection translates MySQL statements for SQLite.
     *
     * @param object $wpdb wpdb or compatible.
     */
    public static function is_sqlite(object $wpdb): bool
    {
        if (\defined('DB_ENGINE') && 'sqlite' === \constant('DB_ENGINE')) {
            return \true;
        }
        return \method_exists($wpdb, 'db_server_info') && \false !== \stripos((string) $wpdb->db_server_info(), 'sqlite');
    }
    /**
     * Drop a table with its foreign keys.
     *
     * The SQLite layer keeps the foreign keys of a dropped table on record and then refuses to
     * create the table again, so there they are removed one by one first.
     *
     * @param object $wpdb  wpdb or compatible.
     * @param string $table Full table name.
     */
    public static function drop_table(object $wpdb, string $table): bool
    {
        if (self::is_sqlite($wpdb)) {
            $keys = $wpdb->get_col($wpdb->prepare('SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table));
            foreach ($keys as $key) {
                $wpdb->query($wpdb->prepare('ALTER TABLE %i DROP FOREIGN KEY %i', $table, $key));
            }
        }
        return \false !== $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
    }
}
