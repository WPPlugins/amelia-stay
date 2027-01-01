<?php

/**
 * Migration contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Every versioned schema migration must implement this interface.
 */
interface MigrationInterface
{
    /**
     * Monotonically increasing version identifier.
     *
     * Migrations execute in version-number order. Once a version has been
     * released, its number must never change.
     */
    public function get_version(): int;
    /**
     * Human-readable description shown in debug logs.
     */
    public function get_description(): string;
    /**
     * Apply the schema change (create tables, add columns, etc.).
     */
    public function up(): void;
    /**
     * Reverse the schema change (drop tables, remove columns, etc.).
     *
     * Not called by the plugin lifecycle: uninstall drops the tables through
     * {@see SchemaManager::drop_all_tables()} and only when the site opted into
     * data deletion.
     */
    public function down(): void;
}
