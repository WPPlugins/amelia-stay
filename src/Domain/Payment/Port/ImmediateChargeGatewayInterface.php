<?php

/**
 * Gateway that takes the money while the payment is created.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Port;

defined( 'ABSPATH' ) || exit;

/**
 * A gateway whose create_payment_intent() charges at once (Square), unlike one that creates an
 * intent or order that is captured later.
 *
 * The charge attempt is stored under charge_key() before the gateway is called, so a charge
 * whose answer is lost, or whose request dies before the result is saved, still has a row the
 * cleanup task can reconcile.
 */
interface ImmediateChargeGatewayInterface extends \AmeliaStay\Domain\Payment\Port\PaymentGatewayInterface
{
    /**
     * Idempotency key create_payment_intent() sends for the same metadata.
     *
     * @param array<string, mixed> $metadata Metadata passed to create_payment_intent().
     */
    public function charge_key(array $metadata): string;
    /**
     * Whether a create_payment_intent() failure leaves it unknown if the money was taken.
     *
     * False only when the gateway made no charge: it refused the payment, the request was
     * rejected before it was sent, or a void of the attempt was confirmed.
     *
     * @param \Throwable $failure What create_payment_intent() threw.
     */
    public function charge_outcome_unknown(\Throwable $failure): bool;
}
