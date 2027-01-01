<?php

/**
 * Bulk access to stored rate-limit options through the options table.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Middleware;

defined( 'ABSPATH' ) || exit;

/**
 * Pages with a keyset query on the unique `option_name` index and deletes
 * with a compare-and-delete, one atomic statement per option.
 */
final class WpdbRateLimitOptionStore implements \AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimitOptionStoreInterface
{
    /**
     * @var object|null
     */
    private ?object $wpdb = null;
    /**
     * Constructor.
     *
     * @param object|null $wpdb WordPress database; the global one when omitted.
     */
    public function __construct(?object $wpdb = null)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Return the next stored options whose name starts with a prefix.
     *
     * @param string $prefix Option-name prefix to match.
     * @param string $after  Last name of the previous page, or an empty string for the first page.
     * @param int    $limit  Maximum number of options to return.
     *
     * @return array<string, string> Raw stored values keyed by option name, in ascending name order.
     */
    public function rows_after(string $prefix, string $after, int $limit): array
    {
        $wpdb = $this->database();
        if (null === $wpdb || $limit < 1) {
            return array();
        }
        $rows = $wpdb->get_results($wpdb->prepare('SELECT option_name, option_value FROM %i WHERE option_name LIKE %s AND option_name > %s ORDER BY option_name ASC LIMIT %d', $wpdb->options, $wpdb->esc_like($prefix) . '%', $after, $limit), \ARRAY_A);
        if (!\is_array($rows)) {
            return array();
        }
        return \array_map('strval', \array_column($rows, 'option_value', 'option_name'));
    }
    /**
     * Delete an option only while it still holds the given raw value.
     *
     * The options API is bypassed for the delete, so the option's object-cache
     * entry is dropped here.
     *
     * @param string $name      Option name.
     * @param string $raw_value Raw stored value the caller based its decision on.
     *
     * @return bool True when the option was deleted, false when it changed or is gone.
     */
    public function delete_unchanged(string $name, string $raw_value): bool
    {
        $wpdb = $this->database();
        if (null === $wpdb) {
            return \false;
        }
        $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name = %s AND option_value = %s', $wpdb->options, $name, $raw_value));
        if (1 !== (int) $deleted) {
            return \false;
        }
        \wp_cache_delete($name, 'options');
        return \true;
    }
    /**
     * The injected database, or the global one once WordPress has set it up.
     */
    private function database(): ?object
    {
        if (null !== $this->wpdb) {
            return $this->wpdb;
        }
        global $wpdb;
        return \is_object($wpdb) ? $wpdb : null;
    }
}
