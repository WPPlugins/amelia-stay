<?php

/**
 * Shared aggregate payment state.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * Interprets SQL payment aggregates.
 */
final class PaymentSummaryStatus
{
    /**
     * Resolve aggregate status from summary row.
     *
     * @param array<string, mixed> $row Summary row.
     */
    public static function from_row(array $row): PaymentStatus
    {
        $payment_count = (int) $row['payment_count'];
        $paid = (int) $row['paid_amount_cents'];
        $refunded = (int) $row['refunded_amount_cents'];
        if ($payment_count <= 0 || (int) $row['pending_count'] > 0) {
            return PaymentStatus::Pending();
        }
        if ($paid > 0 && $refunded >= $paid) {
            return PaymentStatus::Refunded();
        }
        if ($refunded > 0) {
            return PaymentStatus::PartiallyRefunded();
        }
        if ($paid > 0) {
            return PaymentStatus::Succeeded();
        }
        return (int) $row['failed_count'] > 0 ? PaymentStatus::Failed() : PaymentStatus::Pending();
    }
}
