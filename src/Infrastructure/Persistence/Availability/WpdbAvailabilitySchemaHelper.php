<?php

/**
 * Information schema helpers for optional availability columns.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

/**
 * Lightweight schema probes for {@see WpdbAvailabilityRepository}.
 */
final class WpdbAvailabilitySchemaHelper
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb wpdb or test double.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Whether a table exists (information_schema).
     *
     * @param string $table Full table name.
     *
     * @return bool
     *
     * @throws \RuntimeException When the probe fails: a failed probe must never read as "no table".
     */
    public function table_exists(string $table): bool
    {
        if (!\defined('DB_NAME') || '' === \constant('DB_NAME')) {
            return \false;
        }
        $wpdb = $this->wpdb;
        $row = $wpdb->get_var($wpdb->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s LIMIT 1', \constant('DB_NAME'), $table));
        \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::fail_on_error($wpdb, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::SCHEMA_CHECK);
        return null !== $row;
    }
    /**
     * Whether a column exists.
     *
     * @param string $table  Full table name.
     * @param string $column Column name.
     *
     * @return bool
     *
     * @throws \RuntimeException When the probe fails: a failed probe must never read as "no column".
     */
    public function column_exists(string $table, string $column): bool
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SHOW COLUMNS FROM %i LIKE %s', $table, $column));
        \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::fail_on_error($wpdb, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::SCHEMA_CHECK);
        return null !== $row;
    }
}
