<?php

/**
 * Set-based removal of option rows by name prefix.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Uninstall;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes the current site's option rows whose name starts with a prefix.
 *
 * Works in batches with one DELETE per batch instead of one delete_option()
 * per row: the rate limiter alone can hold a row per client IP. Prefixes are
 * matched literally (`_` and `%` are escaped).
 */
final class OptionSweeper
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Rows selected and deleted per statement.
     */
    public const BATCH_SIZE = 500;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Delete every option whose name starts with one of the prefixes.
     *
     * @param array<int,string> $prefixes        Name prefixes to delete. Empty prefixes are ignored.
     * @param array<int,string> $except_prefixes Name prefixes that must survive.
     * @param array<int,string> $except_names    Exact names that must survive.
     * @return int Number of deleted rows.
     */
    public function delete_by_prefixes(array $prefixes, array $except_prefixes = array(), array $except_names = array()): int
    {
        $prefixes = self::non_empty($prefixes);
        if (array() === $prefixes) {
            return 0;
        }
        $except_prefixes = self::non_empty($except_prefixes);
        $except_names = self::non_empty($except_names);
        $deleted = array();
        do {
            $batch = $this->next_batch($prefixes, $except_prefixes, $except_names);
            if (array() === $batch || !$this->delete_names($batch)) {
                break;
            }
            $deleted = \array_merge($deleted, $batch);
            $full_batch = self::BATCH_SIZE === \count($batch);
        } while ($full_batch);
        $this->forget_cached($deleted);
        return \count($deleted);
    }
    /**
     * Select the next batch of matching option names.
     *
     * @param string[] $prefixes        Name prefixes to delete.
     * @param string[] $except_prefixes Name prefixes that must survive.
     * @param string[] $except_names    Exact names that must survive.
     * @return list<string>
     */
    private function next_batch(array $prefixes, array $except_prefixes, array $except_names): array
    {
        $wpdb = $this->wpdb;
        $names = $wpdb->get_col($wpdb->prepare('SELECT option_name FROM %i WHERE (' . \implode(' OR ', \array_fill(0, \count($prefixes), 'option_name LIKE %s')) . ')' . \implode('', \array_fill(0, \count($except_prefixes), ' AND option_name NOT LIKE %s')) . \implode('', \array_fill(0, \count($except_names), ' AND option_name <> %s')) . ' ORDER BY option_name ASC LIMIT %d', array_merge([$wpdb->options], $this->like_patterns($prefixes), $this->like_patterns($except_prefixes), $except_names, [self::BATCH_SIZE])));
        return \is_array($names) ? \array_values(\array_map('strval', $names)) : array();
    }
    /**
     * Delete one batch of options by exact name.
     *
     * @param string[] $names Option names.
     * @return bool False when nothing was deleted, so the caller stops instead of selecting the same rows again.
     */
    private function delete_names(array $names): bool
    {
        $wpdb = $this->wpdb;
        $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name IN (' . \implode(',', \array_fill(0, \count($names), '%s')) . ')', \array_merge(array($wpdb->options), $names)));
        return \false !== $deleted && 0 < (int) $deleted;
    }
    /**
     * LIKE patterns matching names that start with each prefix literally.
     *
     * @param string[] $prefixes Name prefixes.
     * @return list<string>
     */
    private function like_patterns(array $prefixes): array
    {
        $wpdb = $this->wpdb;
        $patterns = array();
        foreach ($prefixes as $prefix) {
            $patterns[] = $wpdb->esc_like($prefix) . '%';
        }
        return $patterns;
    }
    /**
     * Drop the deleted rows from the options cache.
     *
     * @param string[] $names Deleted option names.
     */
    private function forget_cached(array $names): void
    {
        if (array() === $names) {
            return;
        }
        foreach ($names as $name) {
            \wp_cache_delete($name, 'options');
        }
        \wp_cache_delete('alloptions', 'options');
        \wp_cache_delete('notoptions', 'options');
    }
    /**
     * Keep non-empty strings only, so an empty prefix can never match every option.
     *
     * @param array<int,mixed> $values Raw list.
     * @return list<string>
     */
    private static function non_empty(array $values): array
    {
        return \array_values(\array_filter($values, static fn($value): bool => \is_string($value) && '' !== $value));
    }
}
