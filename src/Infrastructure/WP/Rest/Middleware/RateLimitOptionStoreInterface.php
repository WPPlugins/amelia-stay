<?php

/**
 * Bulk access to the options the rate limiter has stored.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Middleware;

defined( 'ABSPATH' ) || exit;

/**
 * What {@see RateLimitCleaner} needs from the options table.
 *
 * The options API can neither list options by prefix nor delete one only
 * while its value is unchanged, so the cleaner depends on this instead.
 */
interface RateLimitOptionStoreInterface
{
    /**
     * Return the next stored options whose name starts with a prefix.
     *
     * @param string $prefix Option-name prefix to match.
     * @param string $after  Last name of the previous page, or an empty string for the first page.
     * @param int    $limit  Maximum number of options to return.
     *
     * @return array<string, string> Raw stored values keyed by option name, in ascending name order, every name greater than `$after`.
     */
    public function rows_after(string $prefix, string $after, int $limit): array;
    /**
     * Delete an option only while it still holds the given raw value.
     *
     * @param string $name      Option name.
     * @param string $raw_value Raw stored value the caller based its decision on.
     *
     * @return bool True when the option was deleted, false when it changed or is gone.
     */
    public function delete_unchanged(string $name, string $raw_value): bool;
}
