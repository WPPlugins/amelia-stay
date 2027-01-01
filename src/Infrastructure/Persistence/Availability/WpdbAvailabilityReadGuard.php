<?php

/**
 * Rejects failure-shaped inventory reads instead of treating them as empty inventory.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * `wpdb::get_results()` returns an empty array and `wpdb::get_var()` returns null when the
 * database reports an error. For consumption counts that shape is indistinguishable from
 * "nothing consumed" and would sell blocked inventory, so a failed read must surface instead.
 */
final class WpdbAvailabilityReadGuard
{
    public const BLOCK_COUNTS = 'External block counts';
    public const HOLD_COUNTS = 'Checkout hold counts';
    public const BOOKED_COUNTS = 'Booked unit counts';
    public const ASSIGNED_STAYS = 'Assigned room stays';
    public const SCHEMA_CHECK = 'Availability schema details';
    /**
     * Throws when the last read reported an error, for reads where an empty result is valid.
     *
     * @param object $wpdb WordPress database connection (reads `last_error`).
     * @param string $what What was being read, for the error message.
     *
     * @throws RuntimeException When the database reported an error.
     */
    public static function fail_on_error(object $wpdb, string $what): void
    {
        if ('' !== (string) $wpdb->last_error) {
            throw new RuntimeException(\esc_html($what . ' could not be loaded.'));
        }
    }
    /**
     * Rows from `get_results()`, or an exception when the read failed.
     *
     * @param object $wpdb WordPress database connection (reads `last_error`).
     * @param mixed  $rows Raw `get_results()` return value.
     * @param string $what What was being read, for the error message.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws RuntimeException When the database reported an error or returned no row set.
     */
    public static function rows_or_fail(object $wpdb, $rows, string $what = self::BLOCK_COUNTS): array
    {
        if ('' !== (string) $wpdb->last_error || !\is_array($rows)) {
            throw new RuntimeException(\esc_html($what . ' could not be loaded.'));
        }
        return $rows;
    }
    /**
     * Scalar count from `get_var()`, or an exception when the read failed.
     *
     * @param object $wpdb WordPress database connection (reads `last_error`).
     * @param mixed  $cnt  Raw `get_var()` return value (null on failure).
     * @param string $what What was being read, for the error message.
     *
     * @throws RuntimeException When the database reported an error or returned no value.
     */
    public static function count_or_fail(object $wpdb, $cnt, string $what = self::BLOCK_COUNTS): int
    {
        if ('' !== (string) $wpdb->last_error || null === $cnt) {
            throw new RuntimeException(\esc_html($what . ' could not be loaded.'));
        }
        return (int) $cnt;
    }
}
