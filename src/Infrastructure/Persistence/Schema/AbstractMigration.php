<?php

/**
 * Base migration with shared helpers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Provides table-name prefixing, dbDelta wrapping, and drop helpers.
 *
 * Subclasses implement {@see MigrationInterface::up()} and
 * {@see MigrationInterface::down()} using these helpers.
 */
abstract class AbstractMigration implements \AmeliaStay\Infrastructure\Persistence\Schema\MigrationInterface
{
    /**
     * WordPress database abstraction.
     *
     * @var \wpdb
     */
    protected $wpdb;
    /**
     * Full table prefix including plugin namespace (e.g. "wp_amst_").
     *
     * @var string
     */
    protected string $prefix;
    /**
     * Charset/collate clause for CREATE TABLE statements.
     *
     * @var string
     */
    protected string $charset_collate;
    /**
     * Constructor — captures $wpdb globals so migrations stay self-contained.
     *
     * @param object|null $database Database object; defaults to the global $wpdb (tests inject a fake).
     */
    public function __construct(?object $database = null)
    {
        if (null === $database) {
            global $wpdb;
            $database = $wpdb;
        }
        $this->wpdb = $database;
        $this->prefix = $database->prefix . 'amst_';
        $this->charset_collate = $database->get_charset_collate();
    }
    /**
     * Resolve the fully-qualified table name.
     *
     * @param string $short_name Table name without prefix (e.g. "properties").
     */
    protected function table(string $short_name): string
    {
        return $this->prefix . $short_name;
    }
    /**
     * Build a schema-unique foreign-key name for the active WordPress prefix.
     *
     * @param string $suffix Constraint-specific suffix.
     */
    protected function foreign_key_name(string $suffix): string
    {
        $name = 'fk_' . $this->prefix . $suffix;
        if (64 >= strlen($name)) {
            return $name;
        }
        return substr($name, 0, 53) . '_' . substr(md5($name), 0, 10);
    }
    /**
     * Check whether a named table constraint exists.
     *
     * @param string $short_table    Table name without plugin prefix.
     * @param string $constraint_name Constraint name.
     */
    protected function schema_constraint_exists(string $short_table, string $constraint_name): bool
    {
        if (!\defined('DB_NAME') || '' === \constant('DB_NAME')) {
            return \false;
        }
        $wpdb = $this->wpdb;
        $table = $this->table($short_table);
        return null !== $wpdb->get_var($wpdb->prepare('SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND CONSTRAINT_NAME = %s LIMIT 1', \constant('DB_NAME'), $table, $constraint_name));
    }
    /**
     * Run one or more CREATE TABLE statements through WordPress dbDelta.
     *
     * @param string $sql SQL containing one or more CREATE TABLE statements.
     * @return string[] Messages returned by dbDelta (useful for debugging).
     * @throws \RuntimeException When dbDelta() cannot be loaded.
     */
    protected function run_dbdelta(string $sql): array
    {
        $upgrade_bootstrap = \defined('ABSPATH') ? \ABSPATH . 'wp-admin/includes/upgrade.php' : '';
        if (!\function_exists('dbDelta') && '' !== $upgrade_bootstrap && \file_exists($upgrade_bootstrap)) {
            require_once $upgrade_bootstrap;
        }
        if (!\function_exists('dbDelta') && !\function_exists('AmeliaStayVendor\dbDelta')) {
            throw new \RuntimeException('dbDelta() could not be loaded; wp-admin/includes/upgrade.php is unavailable.');
        }
        return \dbDelta($sql);
    }
    /**
     * Drop a single plugin table.
     *
     * @param string $short_name Table name without prefix.
     */
    protected function drop_table(string $short_name): void
    {
        $table = $this->table($short_name);
        $wpdb = $this->wpdb;
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
    }
}
