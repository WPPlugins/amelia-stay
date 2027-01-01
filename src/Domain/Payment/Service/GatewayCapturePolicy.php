<?php

/**
 * Decides whether a payment record can still take a capture the gateway reports.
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
 * A pending record always takes a capture. So does an online payment marked failed: a
 * declined attempt or an expired checkout leaves the gateway's payment open, and the guest
 * may still pay it (AMST-232). Refunds and manually recorded payments never leave failed,
 * and a record that is already captured, refunded or voided takes nothing more.
 */
final class GatewayCapturePolicy
{
    /**
     * Whether a capture reported by the gateway can be recorded on this record.
     *
     * @param Payment $payment Existing payment or refund record.
     */
    public static function accepts(Payment $payment): bool
    {
        if (PaymentStatus::Pending() === $payment->status) {
            return \true;
        }
        return PaymentStatus::Failed() === $payment->status && PaymentKind::Payment() === $payment->kind && !$payment->method->is_manual();
    }
}
