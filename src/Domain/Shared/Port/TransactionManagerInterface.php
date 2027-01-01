<?php

/**
 * Database transaction boundaries for application use-cases.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Begins/commits/rolls back a DB transaction; implementations must surface failures.
 */
interface TransactionManagerInterface
{
    /**
     * Start a transaction.
     *
     * @throws \AmeliaStay\Domain\Exception\BookingException When the driver cannot start a transaction.
     */
    public function begin(): void;
    /**
     * Commit the active transaction.
     *
     * @throws \AmeliaStay\Domain\Exception\BookingException When commit fails (caller must not treat the unit as successful).
     */
    public function commit(): void;
    /**
     * Roll back the active transaction.
     *
     * @throws \AmeliaStay\Domain\Exception\BookingException When rollback itself fails.
     */
    public function rollback(): void;
}
