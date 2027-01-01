<?php

/**
 * Calendar payment classification for confirmed bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Net collected and remaining balance derived from booking and payment totals.
 *
 * Balance due = booking total − balance adjustments − net collected (AMST-159):
 * an adjustment lowers what the guest owes without counting as money received.
 */
final class BookingPaymentCondition
{
    /**
     * Build a non-negative payment state.
     *
     * @param int $booking_total_cents Booking total in minor units.
     * @param int $paid_amount_cents   Captured payment total.
     * @param int $refunded_cents      Refunded payment total.
     * @param int $adjustment_cents    Balance adjustments recorded on the booking.
     */
    public function __construct(int $booking_total_cents, int $paid_amount_cents, int $refunded_cents, int $adjustment_cents = 0)
    {
        $this->net_collected_cents = \max(0, $paid_amount_cents - $refunded_cents);
        $this->balance_due_cents = \max(0, $booking_total_cents - \max(0, $adjustment_cents) - $this->net_collected_cents);
    }
    /**
     * Net captured amount after refunds.
     *
     * @var int
     * @readonly
     */
    public int $net_collected_cents;
    /**
     * Remaining balance, clamped at zero.
     *
     * @var int
     * @readonly
     */
    public int $balance_due_cents;
    /**
     * Calendar key for a confirmed booking.
     */
    public function calendar_status(): string
    {
        return 0 === $this->balance_due_cents ? 'confirmed_paid' : 'confirmed_balance_due';
    }
    /**
     * Payment-only condition used by event details.
     */
    public function payment_condition(): string
    {
        return 0 === $this->balance_due_cents ? 'paid' : 'balance_due';
    }
}
