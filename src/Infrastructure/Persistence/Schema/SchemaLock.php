<?php

/**
 * Lock around changes of the site's tables.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/** One request at a time creates or changes tables, whichever schema they belong to. */
final class SchemaLock
{
    /**
     * Option key used as a lightweight mutex.
     *
     * @var string
     */
    public const OPTION = 'ameliastay_schema_lock';
    /**
     * Maximum seconds the lock is held before it is considered stale.
     *
     * @var int
     */
    private const TIMEOUT = 120;
    /**
     * Attempt to acquire the lock.
     *
     * Uses WordPress option functions to implement a lightweight mutex:
     * - add_option() inserts the lock row only when it does not yet exist,
     *   so the first caller wins and subsequent callers receive false.
     * - When add_option() returns false, get_option() reads the stored
     *   timestamp. If the lock is older than TIMEOUT seconds it is
     *   considered stale and forcibly replaced via update_option().
     *
     * Returns true when the lock was acquired, false otherwise.
     */
    public static function acquire(): bool
    {
        $inserted = \add_option(self::OPTION, (string) \time(), '', \false);
        if ($inserted) {
            return \true;
        }
        $lock_time = (int) \get_option(self::OPTION, 0);
        if ($lock_time > 0 && \time() - $lock_time >= self::TIMEOUT) {
            \update_option(self::OPTION, (string) \time(), \false);
            return \true;
        }
        return \false;
    }
    /**
     * Release the lock.
     */
    public static function release(): void
    {
        \delete_option(self::OPTION);
    }
}
