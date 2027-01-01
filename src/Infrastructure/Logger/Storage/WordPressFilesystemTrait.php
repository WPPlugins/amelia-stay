<?php

/**
 * Shared WordPress filesystem and option-based locking helpers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Provides get_filesystem(), acquire_lock(), release_lock(), and
 * get_append_lock_key() for log handler classes that serialise writes
 * via a wp_options mutex.
 */
trait WordPressFilesystemTrait
{
    /**
     * Number of seconds a lock is held before it is treated as stale.
     *
     * @var int
     */
    private int $lock_stale_threshold = 30;
    /**
     * Return the direct filesystem adapter log files are written with.
     *
     * Never the request-wide `$wp_filesystem`; see LogFilesystem for the reason.
     */
    private function get_filesystem(): ?\WP_Filesystem_Base
    {
        return \AmeliaStay\Infrastructure\Logger\Storage\LogFilesystem::direct();
    }
    /**
     * Build lock key used to serialize append operations.
     *
     * @param string $path Log file path.
     */
    private function get_append_lock_key(string $path): string
    {
        return \AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver::APPEND_LOCK_OPTION_PREFIX . \md5($path);
    }
    /**
     * Acquire a short-lived lock option for serialized writes.
     *
     * Uses add_option() for the initial insertion so only the first caller
     * wins. When add_option() returns false the existing timestamp is read;
     * if it is older than $this->lock_stale_threshold a single atomic
     * $wpdb->update() is attempted that constrains the WHERE clause to the
     * exact stale value we just read. Only when the database reports a row
     * was actually updated (affected_rows > 0) is the lock considered
     * acquired, preventing two processes from both believing they hold it.
     *
     * @param string $lock_key Lock option key.
     */
    private function acquire_lock(string $lock_key): bool
    {
        global $wpdb;
        $started_at = \microtime(\true);
        do {
            if (\add_option($lock_key, (string) \time(), '', \false)) {
                return \true;
            }
            $lock_time = (int) \get_option($lock_key, 0);
            if ($lock_time > 0 && \time() - $lock_time >= $this->lock_stale_threshold) {
                $affected = $wpdb->update($wpdb->options, array('option_value' => (string) \time()), array('option_name' => $lock_key, 'option_value' => (string) $lock_time));
                if ($affected) {
                    return \true;
                }
            }
            \usleep(10000);
        } while (\microtime(\true) - $started_at < 0.5);
        return \false;
    }
    /**
     * Release a lock option.
     *
     * @param string $lock_key Lock option key.
     */
    private function release_lock(string $lock_key): void
    {
        \delete_option($lock_key);
    }
}
