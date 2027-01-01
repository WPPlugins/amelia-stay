<?php

/**
 * Shared operations for the tables of an optional module.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * A table that exists only on sites that use its module.
 *
 * An older table, of core or of the module, can hold the id of a row in it. That table is created
 * without the foreign key, and this one adds the key, so both have the same shape whichever was there
 * first.
 */
abstract class AbstractModuleTable extends \AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable implements \AmeliaStay\Infrastructure\Persistence\Schema\ModuleSchemaInterface
{
    /**
     * The column of an older table that refers to the id of this table: `table`, `column`, `constraint` (suffix of
     * the key's name) and `on_delete` (CASCADE or SET NULL). Empty without one.
     *
     * @var array{table?:string,column?:string,constraint?:string,on_delete?:string}
     */
    protected const REFERENCED_BY = array();
    /**
     * Whether the module can work with the stored table. Reads only.
     *
     * An index or key that a table lost, for example when the site was copied, does not count: the
     * module ran with that table before.
     */
    public function is_usable(): bool
    {
        return $this->exists() && array() === $this->missing_columns() && !$this->lacks_reference();
    }
    /**
     * Create what is missing. Can run again after it failed partway.
     *
     * @throws \RuntimeException When the table cannot be created or lacks a column.
     */
    public function ensure(): void
    {
        if (!$this->exists()) {
            $this->create();
            $this->assert_complete();
        }
        if (array() !== $this->missing_columns()) {
            throw new \RuntimeException(\esc_html__('An Amelia Stay table is incomplete. Restore or repair its structure before retrying.', 'amelia-stay'));
        }
        if ($this->lacks_reference()) {
            $this->assert_created($this->add_reference());
        }
    }
    /** Whether the foreign key of that column is missing and can be added. */
    private function lacks_reference(): bool
    {
        if (array() === static::REFERENCED_BY) {
            return \false;
        }
        $wpdb = $this->wpdb;
        $child = $this->table(static::REFERENCED_BY['table']);
        $key = $wpdb->get_var($wpdb->prepare('SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = %s AND LOWER(REFERENCED_TABLE_NAME) = LOWER(%s) LIMIT 1', $child, static::REFERENCED_BY['column'], $this->table(static::NAME)));
        return null === $key && !$this->has_orphans($child);
    }
    /**
     * Whether the older table refers to rows that are gone; the database refuses the key then.
     *
     * @param string $child Older table.
     */
    private function has_orphans(string $child): bool
    {
        $wpdb = $this->wpdb;
        return null !== $wpdb->get_var($wpdb->prepare('SELECT 1 FROM %i c LEFT JOIN %i p ON p.id = c.%i WHERE c.%i IS NOT NULL AND p.id IS NULL LIMIT 1', $child, $this->table(static::NAME), static::REFERENCED_BY['column'], static::REFERENCED_BY['column']));
    }
    /**
     * Add the foreign key of that column.
     *
     * @return int|bool Query result.
     */
    private function add_reference()
    {
        $wpdb = $this->wpdb;
        $child = $this->table(static::REFERENCED_BY['table']);
        $key = $this->foreign_key_name(static::REFERENCED_BY['constraint']);
        $column = static::REFERENCED_BY['column'];
        $parent = $this->table(static::NAME);
        return 'CASCADE' === static::REFERENCED_BY['on_delete'] ? $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD CONSTRAINT %i FOREIGN KEY (%i) REFERENCES %i (`id`) ON DELETE CASCADE', $child, $key, $column, $parent)) : $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD CONSTRAINT %i FOREIGN KEY (%i) REFERENCES %i (`id`) ON DELETE SET NULL', $child, $key, $column, $parent));
    }
}
