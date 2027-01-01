<?php

/**
 * WordPress-backed {@see LockManagerInterface} for short-lived mutexes (one per resource).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Lock;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Port\LockManagerInterface;
/**
 * Lock storage:
 *
 * - When a **persistent external object cache** is active (`wp_using_ext_object_cache()` is true),
 *   {@see self::acquire()} uses {@see \wp_cache_add()} (atomic add). {@see self::renew()} uses
 *   {@see \wp_cache_set()} to extend the TTL while work runs. {@see self::release()} deletes the key.
 *
 * - Otherwise locks use **options** (`add_option` with autoload disabled): {@see self::acquire()}
 *   stores an absolute Unix expiry timestamp. The first {@see \add_option()} is atomic when the
 *   option name is free. When the option exists but is expired, {@see self::acquire()} uses
 *   {@see \get_option()}, then {@see \delete_option()}, then {@see \add_option()} again — that gap
 *   is a **TOCTOU race**: another PHP worker can {@see \add_option()} the same name between
 *   {@see \delete_option()} and the final {@see \add_option()}; **TTL is the safety net** and
 *   callers must tolerate duplicate / overlapping work or guard side effects for
 *   idempotency. Prefer {@see \wp_cache_add()} when `wp_using_ext_object_cache()` is true for a
 *   true atomic acquire.
 */
final class WPTransientLockManager implements LockManagerInterface
{
    /** Object cache group holding the locks when a persistent object cache is active. */
    public const CACHE_GROUP = 'ameliastay_ical_lock';
    /** Prefix of the lock option rows used without a persistent object cache. */
    public const OPTION_PREFIX = 'ameliastay_lock_';
    /** Prefix of these rows up to 1.3.0; uninstall still removes them. */
    public const FORMER_OPTION_PREFIX = 'amst_lock_';
    /**
     * Whether locks use the external object cache (Redis/Memcached) vs options.
     */
    private function uses_atomic_object_cache(): bool
    {
        return \function_exists('wp_using_ext_object_cache') && \wp_using_ext_object_cache();
    }
    /**
     * Option row name for a logical lock key.
     *
     * @param string $key Lock key.
     */
    private function option_name(string $key): string
    {
        return self::OPTION_PREFIX . $key;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $key Lock key.
     */
    public function exists(string $key): bool
    {
        if ($this->uses_atomic_object_cache()) {
            return \false !== \wp_cache_get($key, self::CACHE_GROUP);
        }
        $name = $this->option_name($key);
        $raw = \get_option($name, \false);
        if (\false === $raw) {
            return \false;
        }
        return (int) $raw > \time();
    }
    /**
     * {@inheritDoc}
     *
     * @param string $key         Lock key.
     * @param int    $ttl_seconds Time-to-live in seconds.
     */
    public function acquire(string $key, int $ttl_seconds): bool
    {
        if ($this->uses_atomic_object_cache()) {
            return \wp_cache_add($key, 1, self::CACHE_GROUP, $ttl_seconds);
        }
        $name = $this->option_name($key);
        $expiry = \time() + $ttl_seconds;
        if (\add_option($name, $expiry, '', \false)) {
            return \true;
        }
        $existing = (int) \get_option($name, 0);
        if ($existing > \time()) {
            return \false;
        }
        // TOCTOU: see class docblock — delete_option() then add_option() is not atomic across workers.
        \delete_option($name);
        return \add_option($name, $expiry, '', \false);
    }
    /**
     * {@inheritDoc}
     *
     * @param string $key         Lock key.
     * @param int    $ttl_seconds New TTL window from now.
     */
    public function renew(string $key, int $ttl_seconds): void
    {
        if ($this->uses_atomic_object_cache()) {
            \wp_cache_set($key, 1, self::CACHE_GROUP, $ttl_seconds);
            return;
        }
        $name = $this->option_name($key);
        $raw = \get_option($name, \false);
        if (\false === $raw) {
            return;
        }
        $existing = (int) $raw;
        if ($existing <= \time()) {
            return;
        }
        \update_option($name, \time() + $ttl_seconds, \false);
    }
    /**
     * {@inheritDoc}
     *
     * @param string $key Lock key.
     */
    public function release(string $key): void
    {
        if ($this->uses_atomic_object_cache()) {
            \wp_cache_delete($key, self::CACHE_GROUP);
            return;
        }
        \delete_option($this->option_name($key));
    }
}
