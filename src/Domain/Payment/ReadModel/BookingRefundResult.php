<?php

/**
 * Booking-level refund result.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ReadModel;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregate refund result for all refundable payments on a booking.
 */
final class BookingRefundResult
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
    public int $amount_refunded_cents;
    /**
     * @var BookingPaymentSummary
     * @readonly
     */
    public \AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary $summary;
    /**
     * @var PaymentRefundLine[]
     * @readonly
     */
    public array $payments;
    /**
     * Constructor.
     *
     * @param int                   $booking_id             Booking id.
     * @param int                   $amount_refunded_cents  Amount refunded by this operation.
     * @param BookingPaymentSummary $summary                Updated booking payment summary.
     * @param PaymentRefundLine[]   $payments               Per-payment refund results.
     */
    public function __construct(int $booking_id, int $amount_refunded_cents, \AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary $summary, array $payments)
    {
        $this->booking_id = $booking_id;
        $this->amount_refunded_cents = $amount_refunded_cents;
        $this->summary = $summary;
        $this->payments = $payments;
    }
}
