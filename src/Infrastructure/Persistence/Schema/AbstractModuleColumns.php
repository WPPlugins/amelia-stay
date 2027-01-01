<?php

/**
 * Columns of an optional module in a core table.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Columns that exist only on sites that use, or used, their module.
 *
 * Core neither creates, reads nor writes them and accepts its table with and without them. A stored
 * column is never changed or dropped. A missing one is added where version 1.3.0 had it, so the table
 * has the same shape whichever plugin was there first.
 */
abstract class AbstractModuleColumns implements \AmeliaStay\Infrastructure\Persistence\Schema\ModuleSchemaInterface
{
    /** Core table, without the WordPress/plugin prefix. */
    protected const TABLE = '';
    /**
     * The columns in storage order. Each lists the columns it can follow, the nearest first: a column
     * of another module may be absent, the last one is always a core column.
     *
     * @var array<string,list<string>>
     */
    protected const COLUMNS = array();
    /**
     * WordPress database connection.
     *
     * @var \wpdb
     */
    protected $wpdb;
    /**
     * Capture the current blog's connection.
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
    }
    /**
     * Add one missing column with its released definition.
     *
     * @param string $table  Core table in the active blog.
     * @param string $column Column to add.
     * @param string $after  Column that it follows.
     */
    abstract protected function add(string $table, string $column, string $after): void;
    /** {@inheritDoc} */
    public function is_usable(): bool
    {
        return array() === $this->missing($this->stored());
    }
    /**
     * Add the missing columns in storage order. A repeated call adds only what is still missing.
     *
     * @throws \RuntimeException When the table cannot be read or lacks a column afterwards.
     */
    public function ensure(): void
    {
        $stored = $this->stored();
        $missing = $this->missing($stored);
        if (array() === $missing) {
            return;
        }
        $after = $this->positions($stored);
        foreach ($missing as $column) {
            $this->add($this->table(), $column, $after[$column]);
        }
        if (!$this->is_usable()) {
            throw new \RuntimeException(\esc_html__('Could not add columns to an Amelia Stay table. Check database permissions and server logs, then retry.', 'amelia-stay'));
        }
    }
    /**
     * Column that each column follows once the ones before it are there.
     *
     * @param string[] $stored Columns of the table.
     * @return array<string,string>
     * @throws \RuntimeException When the table is not the core table, or cannot be read.
     */
    private function positions(array $stored): array
    {
        $after = array();
        foreach (static::COLUMNS as $column => $candidates) {
            $present = \array_values(\array_intersect($candidates, $stored));
            if (array() === $present) {
                throw new \RuntimeException(\esc_html__('An Amelia Stay table is incomplete. Restore or repair its structure before retrying.', 'amelia-stay'));
            }
            $after[$column] = $present[0];
            $stored[] = $column;
        }
        return $after;
    }
    /**
     * Columns of the module that are not among the stored ones.
     *
     * @param string[] $stored Columns of the table.
     * @return string[]
     */
    private function missing(array $stored): array
    {
        return \array_diff(\array_keys(static::COLUMNS), $stored);
    }
    /**
     * Columns of the core table; none when it cannot be read.
     *
     * @return string[]
     */
    private function stored(): array
    {
        $wpdb = $this->wpdb;
        return (array) $wpdb->get_col($wpdb->prepare('SHOW COLUMNS FROM %i', $this->table()));
    }
    /** Core table in the active blog. */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_' . static::TABLE;
    }
}
