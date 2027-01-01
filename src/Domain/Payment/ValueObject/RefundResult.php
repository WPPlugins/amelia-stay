<?php

/**
 * Value object returned after a gateway issued a refund.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable result of a successful refund operation.
 */
final class RefundResult
{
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
     * @var PaymentStatus
     * @readonly
     */
    public \AmeliaStay\Domain\Payment\ValueObject\PaymentStatus $resulting_status;
    /**
     * Constructor.
     *
     * @param string        $refund_id             Gateway refund ID.
     * @param int           $amount_refunded_cents  Amount refunded in smallest currency unit.
     * @param PaymentStatus $resulting_status       New status for the payment record.
     */
    public function __construct(string $refund_id, int $amount_refunded_cents, \AmeliaStay\Domain\Payment\ValueObject\PaymentStatus $resulting_status)
    {
        $this->refund_id = $refund_id;
        $this->amount_refunded_cents = $amount_refunded_cents;
        $this->resulting_status = $resulting_status;
    }
}
