<?php

/**
 * Conditional failure write for a payment row.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Marks a payment failed in one write that applies only while the stored row is still
 * pending, so a capture committed in the meantime is never overwritten.
 */
interface PaymentFailureWriterInterface
{
    /**
     * Mark the payment failed if the stored row is still pending.
     *
     * @param int $payment_id Payment primary key.
     * @return bool True when this call moved the row from pending to failed.
     */
    public function fail_if_pending(int $payment_id): bool;
}
