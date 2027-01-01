<?php

/**
 * Charge attempt stored before the gateway answered.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * A gateway that charges at once (Square) gets its payment row, with the charge's idempotency
 * key, before it is called; the gateway's payment ID is added when it answers.
 */
final class ChargeAttempt
{
    /**
     * Whether a payment is such an attempt whose outcome is still unknown: pending, with our
     * key and no gateway transaction, and not entered by staff (manual payments carry a key too).
     *
     * @param Payment $payment Payment record.
     */
    public static function is_unresolved(Payment $payment): bool
    {
        return PaymentKind::Payment() === $payment->kind && PaymentStatus::Pending() === $payment->status && !$payment->method->is_manual() && null !== $payment->idempotency_key && null === $payment->gateway_transaction_id;
    }
}
