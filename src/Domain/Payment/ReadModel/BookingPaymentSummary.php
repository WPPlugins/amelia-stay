<?php

/**
 * Aggregated payment totals for one booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ReadModel;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * Booking-level payment totals computed from payment rows.
 */
final class BookingPaymentSummary
{
    /**
     * @var int
     * @readonly
     */
    public int $booking_id;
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
    public int $retained_amount_cents;
    /**
     * @var PaymentStatus
     * @readonly
     */
    public PaymentStatus $effective_status;
    /**
     * @var int
     * @readonly
     */
    public int $payment_count;
    /**
     * @var int
     * @readonly
     */
    public int $online_pending_count = 0;
    /**
     * Constructor.
     *
     * @param int           $booking_id             Booking id.
     * @param int           $paid_amount_cents      Captured amount.
     * @param int           $refunded_amount_cents  Refunded amount.
     * @param int           $retained_amount_cents  Retained amount.
     * @param PaymentStatus $effective_status       Aggregate status.
     * @param int           $payment_count          Number of active payment rows.
     * @param int           $online_pending_count   Pending payments a gateway is still processing; an expected
     *                                              bank transfer or other manual payment is not one of them.
     */
    public function __construct(int $booking_id, int $paid_amount_cents, int $refunded_amount_cents, int $retained_amount_cents, PaymentStatus $effective_status, int $payment_count, int $online_pending_count = 0)
    {
        $this->booking_id = $booking_id;
        $this->paid_amount_cents = $paid_amount_cents;
        $this->refunded_amount_cents = $refunded_amount_cents;
        $this->retained_amount_cents = $retained_amount_cents;
        $this->effective_status = $effective_status;
        $this->payment_count = $payment_count;
        $this->online_pending_count = $online_pending_count;
    }
}
