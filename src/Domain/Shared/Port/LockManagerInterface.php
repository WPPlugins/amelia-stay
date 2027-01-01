<?php

/**
 * Short-lived locks for domain workflows (a mutex per resource).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Existence / acquire / release for a named lock key.
 */
interface LockManagerInterface
{
    /** Stored mutex prefix shared by imports and export telemetry. */
    public const CALENDAR_SYNC_PREFIX = 'amelia_stay_ical_sync_lock_';
    /**
     * Whether a lock is currently held.
     *
     * @param string $key Lock key.
     */
    public function exists(string $key): bool;
    /**
     * Try to acquire a lock; fails when already held.
     *
     * @param string $key        Lock key.
     * @param int    $ttl_seconds Time-to-live in seconds.
     *
     * @return bool True when the lock was acquired.
     */
    public function acquire(string $key, int $ttl_seconds): bool;
    /**
     * Extend TTL for a lock already held by this process (heartbeat during long work).
     *
     * Call only after a successful {@see acquire()}; behavior if the lock was lost is implementation-defined.
     *
     * @param string $key         Lock key.
     * @param int    $ttl_seconds New TTL window from "now".
     */
    public function renew(string $key, int $ttl_seconds): void;
    /**
     * Release a lock key (no-op if not held).
     *
     * @param string $key Lock key.
     */
    public function release(string $key): void;
}
