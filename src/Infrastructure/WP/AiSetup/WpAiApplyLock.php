<?php

/**
 * AI apply lock in a WordPress option.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Port\AiApplyLockInterface;
/**
 * The lock is the non-autoloaded option `ameliastay_ai_apply_lock` holding the Unix time it was
 * taken and a token of the request that took it (`1731200000:9f2c…`).
 *
 * Every step is one statement on the options table, so two requests cannot both win: taking the
 * lock is an INSERT that skips an existing row, taking over an abandoned lock (its request died)
 * updates the row only while it still holds the value that was read, and releasing deletes the
 * row only while it still holds this request's own value. A request that was displaced after the
 * stale limit therefore cannot release the lock of the request that replaced it.
 */
final class WpAiApplyLock implements AiApplyLockInterface
{
    /**
     * @var object|null
     */
    private ?object $wpdb = null;
    public const OPTION = 'ameliastay_ai_apply_lock';
    /**
     * The value this request wrote when it took the lock.
     *
     * @var string|null
     */
    private ?string $held = null;
    /**
     * Constructor.
     *
     * @param object|null $wpdb Database; the global one when omitted.
     */
    public function __construct(?object $wpdb = null)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $stale_after_seconds Age after which a held lock counts as abandoned.
     */
    public function acquire(int $stale_after_seconds): bool
    {
        $wpdb = $this->database();
        if (null === $wpdb) {
            return \false;
        }
        $now = \time();
        $value = $now . ':' . \bin2hex(\random_bytes(8));
        if ($this->insert($wpdb, $value)) {
            return \true;
        }
        $current = $wpdb->get_var($wpdb->prepare('SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, self::OPTION));
        // Released between the two statements: one more try, which again only one request wins.
        if (null === $current) {
            return $this->insert($wpdb, $value);
        }
        $current = (string) $current;
        $taken_at = self::taken_at($current);
        if ($taken_at > 0 && $now - $taken_at < $stale_after_seconds) {
            return \false;
        }
        $updated = $wpdb->query($wpdb->prepare('UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value = %s', $wpdb->options, $value, self::OPTION, $current));
        return 1 === (int) $updated && $this->hold($value);
    }
    /**
     * {@inheritDoc}
     */
    public function release(): void
    {
        $wpdb = $this->database();
        if (null === $wpdb || null === $this->held) {
            return;
        }
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name = %s AND option_value = %s', $wpdb->options, self::OPTION, $this->held));
        $this->held = null;
        \wp_cache_delete(self::OPTION, 'options');
    }
    /**
     * Create the row unless it exists; true when this request created it.
     *
     * @param object $wpdb  Database.
     * @param string $value Lock value.
     */
    private function insert(object $wpdb, string $value): bool
    {
        $inserted = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)', $wpdb->options, self::OPTION, $value, 'no'));
        return 1 === (int) $inserted && $this->hold($value);
    }
    /**
     * Remember the value this request holds. The options API is bypassed, so the option's
     * object-cache entry is dropped here.
     *
     * @param string $value Lock value.
     */
    private function hold(string $value): bool
    {
        $this->held = $value;
        \wp_cache_delete(self::OPTION, 'options');
        return \true;
    }
    /**
     * Unix time a lock value was taken at, or 0 when it has none.
     *
     * @param string $value Stored value.
     */
    private static function taken_at(string $value): int
    {
        $time = \explode(':', $value)[0];
        return \ctype_digit($time) ? (int) $time : 0;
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
