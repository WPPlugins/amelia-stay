<?php

/**
 * The bank transfer a booking is waiting for.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * A booking expects at most one bank transfer at a time (AMST-160).
 */
final class PendingBankTransfer
{
    /**
     * First pending bank transfer among a booking's payments.
     *
     * @param Payment[] $payments Payments of one booking, oldest first.
     */
    public static function among(array $payments): ?Payment
    {
        foreach ($payments as $payment) {
            if (PaymentKind::Payment() === $payment->kind && PaymentMethod::BankTransfer() === $payment->method && PaymentStatus::Pending() === $payment->status) {
                return $payment;
            }
        }
        return null;
    }
}
