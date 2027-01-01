<?php

/**
 * Shared operations for canonical table definitions.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\DatabaseEngine;
/** Tables are created once; recovery never alters an existing table. */
abstract class AbstractSchemaTable
{
    public const NAME = '';
    protected const COLUMNS = array();
    protected const INDEXES = array();
    protected const FOREIGN_KEYS = 0;
    /** WordPress database connection.
     *
     * @var \wpdb
     */
    protected $wpdb;
    /**
     * Connection character set.
     *
     * @var string
     */
    protected string $charset;
    /**
     * Connection collation.
     *
     * @var string
     */
    protected string $collation;
    /** Capture the current blog's connection and character set. */
    public function __construct()
    {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->charset = '' !== $wpdb->charset ? $wpdb->charset : 'utf8mb4';
        $this->collation = '' !== $wpdb->collate ? $wpdb->collate : (string) $wpdb->get_var($wpdb->prepare('SELECT DEFAULT_COLLATE_NAME FROM information_schema.CHARACTER_SETS WHERE CHARACTER_SET_NAME = %s', $this->charset));
    }
    /** Create this final table, including its keys and constraints. */
    abstract public function create(): void;
    /**
     * Resolve a table in the active blog.
     *
     * @param string $name Unprefixed plugin table name.
     */
    protected function table(string $name): string
    {
        return $this->wpdb->prefix . 'amst_' . $name;
    }
    /**
     * Constraints must be unique across all blogs in a database.
     *
     * @param string $suffix Constraint suffix.
     */
    protected function foreign_key_name(string $suffix): string
    {
        $name = 'fk_' . $this->wpdb->prefix . 'amst_' . $suffix;
        return strlen($name) <= 64 ? $name : substr($name, 0, 53) . '_' . substr(md5($name), 0, 10);
    }
    /** Whether the table exists, without matching underscores as wildcards. */
    public function exists(): bool
    {
        $wpdb = $this->wpdb;
        return $this->table(static::NAME) === $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($this->table(static::NAME))));
    }
    /**
     * Required index names, including any names derived from the active blog prefix.
     *
     * @return string[]
     */
    protected function required_indexes(): array
    {
        return static::INDEXES;
    }
    /**
     * Required columns the stored table does not have.
     *
     * @return string[]
     */
    protected function missing_columns(): array
    {
        $wpdb = $this->wpdb;
        return array_diff(static::COLUMNS, (array) $wpdb->get_col($wpdb->prepare('SHOW COLUMNS FROM %i', $this->table(static::NAME))));
    }
    /**
     * Reject incomplete tables rather than stamping a successful installation.
     *
     * @throws \RuntimeException When an existing table needs manual repair.
     */
    public function assert_complete(): void
    {
        if (!$this->exists()) {
            throw new \RuntimeException(\esc_html__('Amelia Stay tables are missing. Restore a backup or run explicit schema recovery.', 'amelia-stay'));
        }
        $wpdb = $this->wpdb;
        $indexes = $wpdb->get_col($wpdb->prepare('SHOW INDEX FROM %i', $this->table(static::NAME)), 2);
        $foreign_keys = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = %s', $this->table(static::NAME)));
        if ($foreign_keys < static::FOREIGN_KEYS || array() !== $this->missing_columns() || array() !== array_diff($this->required_indexes(), $indexes)) {
            throw new \RuntimeException(\esc_html__('An Amelia Stay table is incomplete. Restore or repair its structure before retrying.', 'amelia-stay'));
        }
    }
    /**
     * Fail closed immediately after DDL errors.
     *
     * @param int|bool $result Database query result.
     * @throws \RuntimeException When table creation fails.
     */
    protected function assert_created($result): void
    {
        if (\false === $result) {
            throw new \RuntimeException(\esc_html__('Could not create an Amelia Stay table. Check database permissions and server logs, then retry.', 'amelia-stay'));
        }
    }
    /** Drop this table only, after its dependants have been removed. */
    public function drop(): void
    {
        $this->assert_created(DatabaseEngine::drop_table($this->wpdb, $this->table(static::NAME)));
    }
}
