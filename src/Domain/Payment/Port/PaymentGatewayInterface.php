<?php

/**
 * Payment gateway contract.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\RefundResult;
/**
 * Abstracts the underlying payment processor of one gateway.
 */
interface PaymentGatewayInterface
{
    /**
     * Stable gateway name used for persistence and routing.
     *
     * @return string
     */
    public function get_gateway_name(): string;
    /**
     * Supply the gateway credentials (encrypted) before any operation.
     *
     * Must be called once per request with the property's stored credentials
     * before create_payment_intent(), refund(), or retrieve_payment_intent().
     *
     * @param string $encrypted_credentials Gateway credentials of the property.
     */
    public function set_credentials(string $encrypted_credentials): void;
    /**
     * Create the payment at the gateway and return what the guest's browser needs to complete it.
     *
     * @param int    $amount_cents Charge amount in smallest currency unit.
     * @param string $currency     ISO 4217 lowercase (e.g. 'usd').
     * @param array  $metadata     Key-value pairs stored with the payment (e.g. booking_id).
     *
     * @return PaymentIntentResult
     */
    public function create_payment_intent(int $amount_cents, string $currency, array $metadata): PaymentIntentResult;
    /**
     * Retrieve the current status and amount of a payment from the gateway.
     *
     * @param string $payment_intent_id Gateway payment, intent or order ID.
     *
     * @return array{status: string, amount: int|null, amount_received?: int, currency?: string|null, charge_id?: string|null} Status and optional captured amount evidence.
     */
    public function retrieve_payment_intent(string $payment_intent_id): array;
    /**
     * Issue a full or partial refund against an earlier charge.
     *
     * @param string      $payment_intent_id Gateway ID the refund is made against: the transaction or its capture.
     * @param int|null    $amount_cents      Amount to refund; null refunds the full amount.
     * @param string|null $currency          Currency of the refunded payment (ISO 4217).
     * @param string|null $idempotency_key   Same key, same refund: the gateway returns the refund it already made.
     *
     * @return RefundResult
     *
     * @throws \AmeliaStay\Domain\Exception\PaymentException With code REFUND_DECLINED when the gateway refused
     *                                                       and made no refund; any other code means the outcome is unknown.
     */
    public function refund(string $payment_intent_id, ?int $amount_cents = null, ?string $currency = null, ?string $idempotency_key = null): RefundResult;
    /**
     * Current outcome of a refund issued earlier.
     *
     * @param string $refund_id Gateway refund ID.
     *
     * @return PaymentStatus Refunded, Pending or Failed.
     */
    public function refund_status(string $refund_id): PaymentStatus;
    /**
     * Verify and parse a raw webhook payload.
     *
     * @param string $payload        Raw request body.
     * @param string $sig_header     Value of the signature header.
     * @param string $webhook_secret Decrypted webhook secret for this property.
     *
     * @return object Event object with ->type and ->data->object.
     *
     * @throws \UnexpectedValueException                     On malformed payload.
     * @throws \AmeliaStay\Domain\Exception\PaymentException On signature verification failure.
     */
    public function construct_webhook_event(string $payload, string $sig_header, string $webhook_secret): object;
}
