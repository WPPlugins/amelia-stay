<?php

/**
 * Add the nullable rate plan meal plan after baseline 1.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
/**
 * The meal plan key is validated in the application, not by a database enum (AMST-299 D1).
 * Existing rate plans keep `NULL`, which means "not set".
 */
final class Migration_007_Rate_Plan_Meal_Plan extends AbstractMigration
{
    /** Incremental schema version. */
    public function get_version(): int
    {
        return 7;
    }
    /** Migration description. */
    public function get_description(): string
    {
        return 'Add the rate plan meal plan';
    }
    /**
     * Add the column only when it is missing, so a retry is a no-op.
     *
     * @throws \RuntimeException When inspection or DDL fails, so the version is not stamped.
     */
    public function up(): void
    {
        $wpdb = $this->wpdb;
        $table = $this->table('rate_plans');
        $existing = $wpdb->get_var($wpdb->prepare('SHOW COLUMNS FROM %i WHERE Field = %s', $table, 'meal_plan'));
        if ('' !== $wpdb->last_error) {
            throw new \RuntimeException('Could not inspect the rate plan meal plan column.');
        }
        if (null !== $existing) {
            return;
        }
        $result = $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD COLUMN meal_plan varchar(32) DEFAULT NULL', $table));
        if (\false === $result) {
            throw new \RuntimeException('Could not add the rate plan meal plan column.');
        }
    }
    /** Meal plans are configuration that staff set; production rollback never drops the column. */
    public function down(): void
    {
    }
}
