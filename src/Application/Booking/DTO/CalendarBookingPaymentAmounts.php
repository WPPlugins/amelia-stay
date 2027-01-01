<?php

/**
 * Calendar booking payment amounts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Groups the monetary values used by the booking-drawer payment summary.
 */
final class CalendarBookingPaymentAmounts
{
    /**
     * @var int
     * @readonly
     */
    public int $paid_amount_cents;
    /**
     * @var int
     * @readonly
     */
    public int $refunded_amount_cents;
    /**
     * @var int
     * @readonly
     */
    public int $net_collected_cents;
    /**
     * @var int
     * @readonly
     */
    public int $deposit_required_cents;
    /**
     * @var int
     * @readonly
     */
    public int $deposit_due_cents;
    /**
     * @var int
     * @readonly
     */
    public int $balance_due_cents;
    /**
     * @var int
     * @readonly
     */
    public int $refund_due_cents;
    /**
     * @var int
     * @readonly
     */
    public int $adjustments_cents = 0;
    /**
     * Constructor.
     *
     * @param int $paid_amount_cents          Captured amount.
     * @param int $refunded_amount_cents      Refunded amount.
     * @param int $net_collected_cents        Captured less refunded.
     * @param int $deposit_required_cents     Required deposit.
     * @param int $deposit_due_cents          Remaining deposit.
     * @param int $balance_due_cents          Remaining guest balance.
     * @param int $refund_due_cents           Amount owed back to the guest.
     * @param int $adjustments_cents          Balance adjustments that reduced what the booking owes (AMST-159).
     */
    public function __construct(int $paid_amount_cents, int $refunded_amount_cents, int $net_collected_cents, int $deposit_required_cents, int $deposit_due_cents, int $balance_due_cents, int $refund_due_cents, int $adjustments_cents = 0)
    {
        $this->paid_amount_cents = $paid_amount_cents;
        $this->refunded_amount_cents = $refunded_amount_cents;
        $this->net_collected_cents = $net_collected_cents;
        $this->deposit_required_cents = $deposit_required_cents;
        $this->deposit_due_cents = $deposit_due_cents;
        $this->balance_due_cents = $balance_due_cents;
        $this->refund_due_cents = $refund_due_cents;
        $this->adjustments_cents = $adjustments_cents;
    }
}
