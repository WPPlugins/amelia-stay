<?php

/**
 * Tells a locking read that found no row from one that failed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * `wpdb::get_row()` returns null both when no row matches and when the statement failed. For a
 * `SELECT ... FOR UPDATE` the second case (lock wait timeout, deadlock) must not read as "not
 * found": the caller would go on without the lock it asked for.
 */
final class WpdbLockedRead
{
    /**
     * The row of a locking read, null when none matched, or an exception when the read failed.
     *
     * @param object $wpdb WordPress database connection (reads `last_error`).
     * @param mixed  $row  Raw `get_row()` return value.
     * @param string $what What was being locked, for the error message.
     *
     * @return array<string, mixed>|null
     *
     * @throws RuntimeException When the database reported an error.
     */
    public static function row_or_fail(object $wpdb, $row, string $what): ?array
    {
        if (\is_array($row)) {
            return $row;
        }
        if ('' !== (string) $wpdb->last_error) {
            throw new RuntimeException(\esc_html(\sprintf('%s could not be locked: %s', $what, (string) $wpdb->last_error)));
        }
        return null;
    }
}
