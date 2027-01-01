<?php

/**
 * WordPress $wpdb transaction control.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
/**
 * Maps transaction SQL to {@see BookingException} on driver failure.
 */
final class WpdbTransactionManager implements TransactionManagerInterface, \AmeliaStay\Domain\Finance\Port\SnapshotTransactionManagerInterface
{
    /**
     * Database handle.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Nesting is connection-scoped; -1 marks a session whose recovery failed.
     *
     * SplObjectStorage rather than WeakMap, because the code must also run on PHP 7.4 after the
     * Rector build. Holding the connection object for the request is harmless: wpdb lives that long.
     *
     * @var \SplObjectStorage<object, int>|null
     */
    private static ?\SplObjectStorage $depths = null;
    /**
     * Creates a transaction manager bound to wpdb.
     *
     * @param object $wpdb wpdb or compatible (must implement query(string): mixed).
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        self::$depths ??= new \SplObjectStorage();
    }
    /**
     * Whether a transaction begun through this manager is open on the connection.
     *
     * Repositories that issue their own START TRANSACTION / COMMIT join such a transaction instead
     * of starting one: a nested START TRANSACTION implicitly commits the outer one, which would
     * break the caller's rollback.
     *
     * @param object $wpdb wpdb or compatible.
     */
    public static function has_active_transaction(object $wpdb): bool
    {
        return null !== self::$depths && (self::$depths[$wpdb] ?? 0) > 0;
    }
    /**
     * Starts a database transaction.
     *
     * @throws BookingException When START TRANSACTION fails.
     */
    public function begin(): void
    {
        $this->assert_connection_usable();
        $depth = self::$depths[$this->wpdb] ?? 0;
        if ($depth > 0) {
            self::$depths[$this->wpdb] = $depth + 1;
            return;
        }
        if (\false === $this->wpdb->query('START TRANSACTION')) {
            $message = \__('Booking transaction could not be started.', 'amelia-stay');
            $ex = new BookingException($message, 'ameliastay_booking_transaction_begin_failed', 500);
            throw $ex;
        }
        self::$depths[$this->wpdb] = 1;
    }
    /**
     * Begin a nonlocking consistent read, preserving any outer transaction.
     *
     * Isolation applies to the next transaction only, not to pooled session defaults.
     * SQLite has no such statement: a transaction there always reads one snapshot.
     *
     * @throws BookingException When snapshot isolation cannot be selected.
     */
    public function begin_snapshot(): void
    {
        $this->assert_connection_usable();
        if (0 === (self::$depths[$this->wpdb] ?? 0) && !\AmeliaStay\Infrastructure\Persistence\DatabaseEngine::is_sqlite($this->wpdb) && \false === $this->wpdb->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ')) {
            throw new BookingException(esc_html__('Pricing snapshot could not be started.', 'amelia-stay'), 'ameliastay_pricing_read_failed', 500);
        }
        $this->begin();
    }
    /**
     * Commits the active database transaction.
     *
     * @throws BookingException When COMMIT fails.
     */
    public function commit(): void
    {
        $this->assert_connection_usable();
        $depth = self::$depths[$this->wpdb] ?? 0;
        if ($depth > 1) {
            self::$depths[$this->wpdb] = $depth - 1;
            return;
        }
        if (\false === $this->wpdb->query('COMMIT')) {
            $message = \__('Booking transaction commit failed.', 'amelia-stay');
            $ex = new BookingException($message, 'ameliastay_booking_transaction_commit_failed', 500);
            throw $ex;
        }
        self::$depths[$this->wpdb] = 0;
    }
    /**
     * Rolls back the active transaction, replacing the unsafe session if rollback fails.
     *
     * @throws \Throwable When rollback fails, after session recovery is attempted.
     */
    public function rollback(): void
    {
        $this->assert_connection_usable();
        try {
            $this->execute_rollback();
        } catch (\Throwable $error) {
            $this->recover_connection();
            throw $error;
        }
        self::$depths[$this->wpdb] = 0;
    }
    /**
     * Execute rollback without losing a driver exception.
     *
     * @throws BookingException When the driver reports rollback failure.
     */
    private function execute_rollback(): void
    {
        if (\false === $this->wpdb->query('ROLLBACK')) {
            $message = \__('Booking transaction rollback failed.', 'amelia-stay');
            $ex = new BookingException($message, 'ameliastay_booking_transaction_rollback_failed', 500);
            throw $ex;
        }
    }
    /**
     * Discard the failed session before reconnecting the same shared database object.
     *
     * Ordinary wpdb queries stop when ready is false. The negative depth additionally
     * prevents every transaction manager sharing this object from reusing stale nesting.
     */
    private function recover_connection(): void
    {
        self::$depths[$this->wpdb] = -1;
        $this->wpdb->ready = \false;
        $recovered = \false;
        try {
            if ($this->wpdb->close() || null === $this->wpdb->dbh) {
                $recovered = $this->reconnect();
            }
        } catch (\Throwable $recovery_error) {
            unset($recovery_error);
        }
        $this->wpdb->ready = $recovered;
        self::$depths[$this->wpdb] = $recovered ? 0 : -1;
    }
    /** Reconnect and verify database selection, which can fail after the socket connects. */
    private function reconnect(): bool
    {
        return $this->wpdb->db_connect(\false) && $this->wpdb->ready;
    }
    /**
     * Reject further transaction commands after an unsuccessful session replacement.
     *
     * @throws BookingException When this request cannot safely reuse the database object.
     */
    private function assert_connection_usable(): void
    {
        if (-1 === (self::$depths[$this->wpdb] ?? 0)) {
            throw new BookingException(\esc_html__('Database session recovery failed; further database work is disabled for this request.', 'amelia-stay'), 'ameliastay_booking_transaction_connection_unusable', 500);
        }
    }
}
