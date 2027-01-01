<?php

/**
 * Transactions that can read a consistent snapshot.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
/** A snapshot covers property, guest, booking lines and payment reads together. */
interface SnapshotTransactionManagerInterface extends TransactionManagerInterface
{
    /** Start a repeatable read transaction before acquiring the booking lock. */
    public function begin_snapshot(): void;
}
