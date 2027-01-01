<?php

/**
 * Per-request lock for Transactions actions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

/**
 * Lets one request at a time run an action on a given transaction.
 *
 * The lock is a row in the options table whose value is the owner token
 * ("<unix time>:<random>"). Claiming is a single INSERT IGNORE, taking over an
 * abandoned lock is a compare-and-swap on the token, and release deletes the
 * row only while it still holds the caller's token. Every step is one atomic
 * statement, so two requests can never both own the lock.
 *
 * Takeover is time based, so on its own it cannot stop a refund that is still
 * waiting on the gateway; the gateway idempotency key in PaymentService does.
 */
final class TransactionActionLock
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Prefix of the lock option rows; the payment id follows.
     */
    public const OPTION_PREFIX = 'ameliastay_tx_lock_';
    /**
     * After this long an unreleased lock is treated as abandoned.
     */
    public const STALE_SECONDS = 120;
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
     * Claim the lock.
     *
     * @param string $name Lock name (option name).
     * @return string|null Owner token, or null while another request holds it.
     */
    public function claim(string $name): ?string
    {
        $wpdb = $this->wpdb;
        $owner = \time() . ':' . \bin2hex(\random_bytes(8));
        $inserted = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $wpdb->options, $name, $owner));
        if (1 === (int) $inserted) {
            return $owner;
        }
        $held = (string) $wpdb->get_var($wpdb->prepare('SELECT option_value FROM %i WHERE option_name = %s LIMIT 1', $wpdb->options, $name));
        if ('' === $held || \time() - (int) \strtok($held, ':') < self::STALE_SECONDS) {
            return null;
        }
        $replaced = $wpdb->query($wpdb->prepare('UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value = %s', $wpdb->options, $owner, $name, $held));
        return 1 === (int) $replaced ? $owner : null;
    }
    /**
     * Whether the caller still owns the lock: false once another request took an abandoned lock over.
     *
     * @param string $name  Lock name.
     * @param string $owner Token returned by claim().
     */
    public function holds(string $name, string $owner): bool
    {
        $wpdb = $this->wpdb;
        return $owner === (string) $wpdb->get_var($wpdb->prepare('SELECT option_value FROM %i WHERE option_name = %s LIMIT 1', $wpdb->options, $name));
    }
    /**
     * Release the lock if the caller still owns it.
     *
     * @param string $name  Lock name.
     * @param string $owner Token returned by claim().
     */
    public function release(string $name, string $owner): void
    {
        $wpdb = $this->wpdb;
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name = %s AND option_value = %s', $wpdb->options, $name, $owner));
    }
}
