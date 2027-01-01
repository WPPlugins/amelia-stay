<?php

/**
 * Rules for replacing an expected or captured payment amount.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/** Keep payment amount changes limited to their supported pending transitions. */
final class PaymentAmountChangePolicy
{
    /**
     * Validate a replacement expectation for an unpaid bank transfer.
     *
     * @param Payment $payment Existing payment.
     * @param int     $amount_cents New expected amount.
     * @throws PaymentException When locked or the amount is not positive.
     */
    public static function assert_expected(Payment $payment, int $amount_cents): void
    {
        self::assert_changeable(PaymentMethod::BankTransfer() === $payment->method && PaymentStatus::Pending() === $payment->status);
        if ($amount_cents < 1) {
            throw new PaymentException('The amount must be greater than zero.', 'ameliastay_payment_amount_invalid', 422);
        }
    }
    /**
     * Validate actual captured money for an online payment that can still take a capture.
     *
     * @param Payment $payment Existing payment.
     * @param int     $amount_cents Actual captured amount.
     * @throws PaymentException When locked or the amount is negative.
     */
    public static function assert_captured(Payment $payment, int $amount_cents): void
    {
        self::assert_changeable(\AmeliaStay\Domain\Payment\Service\GatewayCapturePolicy::accepts($payment) && PaymentKind::Payment() === $payment->kind && !$payment->method->is_manual());
        if ($amount_cents < 0) {
            throw new PaymentException('The captured amount cannot be negative.', 'ameliastay_payment_amount_invalid', 422);
        }
    }
    /**
     * Reject a transition whose record is already fixed.
     *
     * @param bool $allowed Whether this transition is supported.
     * @throws PaymentException When the amount is locked.
     */
    private static function assert_changeable(bool $allowed): void
    {
        if (!$allowed) {
            throw new PaymentException('The amount of this payment can no longer change.', 'ameliastay_payment_amount_locked', 409);
        }
    }
}
