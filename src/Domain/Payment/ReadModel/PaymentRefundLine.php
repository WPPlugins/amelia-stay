<?php

/**
 * Refund result for one payment row.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ReadModel;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * Single payment row refund result.
 */
final class PaymentRefundLine
{
    /**
     * @var int
     * @readonly
     */
    public int $payment_id;
    /**
     * @var string
     * @readonly
     */
    public string $refund_id;
    /**
     * @var int
     * @readonly
     */
    public int $amount_refunded_cents;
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
     * @var string
     * @readonly
     */
    public string $settlement_reason;
    /**
     * @var PaymentStatus
     * @readonly
     */
    public PaymentStatus $status;
    /**
     * Constructor.
     *
     * @param int           $payment_id            Payment id.
     * @param string        $refund_id             Gateway refund id.
     * @param int           $amount_refunded_cents Amount refunded.
     * @param int           $refunded_amount_cents Payment refunded total.
     * @param int           $retained_amount_cents Payment retained total.
     * @param string        $settlement_reason     Settlement reason.
     * @param PaymentStatus $status                Payment status.
     */
    public function __construct(int $payment_id, string $refund_id, int $amount_refunded_cents, int $refunded_amount_cents, int $retained_amount_cents, string $settlement_reason, PaymentStatus $status)
    {
        $this->payment_id = $payment_id;
        $this->refund_id = $refund_id;
        $this->amount_refunded_cents = $amount_refunded_cents;
        $this->refunded_amount_cents = $refunded_amount_cents;
        $this->retained_amount_cents = $retained_amount_cents;
        $this->settlement_reason = $settlement_reason;
        $this->status = $status;
    }
}
