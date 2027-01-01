<?php

/**
 * Orchestrates payment creation and refunds.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Port\ImmediateChargeGatewayInterface;
use AmeliaStay\Domain\Payment\Port\PaymentGatewayInterface;
use AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary;
use AmeliaStay\Domain\Payment\ReadModel\BookingRefundResult;
use AmeliaStay\Domain\Payment\ReadModel\PaymentRefundLine;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\RetentionAllocator;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
use AmeliaStay\Domain\Payment\ValueObject\PaymentSettlement;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\PaymentType;
use AmeliaStay\Domain\Payment\ValueObject\RefundResult;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
/**
 * Application service that wraps gateway calls with persistence.
 */
final class PaymentService
{
    /**
     * @var PaymentGatewayRegistry
     */
    private \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways;
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $repo;
    /**
     * Writes refunds into the ledger.
     *
     * @var RefundLedger
     */
    private \AmeliaStay\Application\Payment\Service\RefundLedger $ledger;
    /**
     * Constructor.
     *
     * @param PaymentGatewayRegistry      $gateways Registered gateway descriptors.
     * @param PaymentRepositoryInterface  $repo            Persistence.
     * @param BookingPaymentAuditService  $audit           Booking payment audit writer.
     * @param TransactionManagerInterface $transactions    Database transaction boundary.
     */
    public function __construct(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways, PaymentRepositoryInterface $repo, \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit, TransactionManagerInterface $transactions)
    {
        $this->gateways = $gateways;
        $this->repo = $repo;
        $this->ledger = new \AmeliaStay\Application\Payment\Service\RefundLedger($repo, $audit, $transactions);
    }
    /** Registry shared with booking policy and amount validation callers. */
    public function gateway_registry(): \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry
    {
        return $this->gateways;
    }
    /**
     * Create the payment at the gateway and persist a pending payment record.
     *
     * @param int                  $booking_id            FK to amst_bookings.
     * @param int                  $property_id           FK to amst_properties.
     * @param int                  $amount_cents          Charge amount in smallest currency unit.
     * @param string               $currency              ISO 4217 lowercase (e.g. 'usd').
     * @param PaymentType          $type                  Charge mode.
     * @param string               $encrypted_credentials Gateway credentials of this property.
     * @param array<string,string> $extra_metadata        Additional gateway metadata.
     * @param string               $gateway_name          Explicit gateway key; an empty key is not configured.
     *
     * @return PaymentIntentResult What the guest's browser needs to complete the payment.
     *
     * @throws \InvalidArgumentException When amount_cents is not a positive integer.
     */
    public function initiate_payment(int $booking_id, int $property_id, int $amount_cents, string $currency, PaymentType $type, string $encrypted_credentials = '', array $extra_metadata = array(), string $gateway_name = ''): PaymentIntentResult
    {
        if ($amount_cents <= 0) {
            throw new \InvalidArgumentException('amount_cents must be greater than 0.');
        }
        $gateway = $this->resolve_gateway($gateway_name);
        if ('' !== $encrypted_credentials) {
            $gateway->set_credentials($encrypted_credentials);
        }
        unset($extra_metadata['booking_id']);
        $metadata = array_merge(array('booking_id' => (string) $booking_id), $extra_metadata);
        if ($gateway instanceof ImmediateChargeGatewayInterface) {
            // The money is taken in this call: store the attempt first (ImmediateChargeRecorder).
            return (new \AmeliaStay\Application\Payment\Service\ImmediateChargeRecorder($this->repo))->charge($gateway, \AmeliaStay\Application\Payment\Service\OnlinePayment::pending($booking_id, $property_id, null, $type, $amount_cents, $currency, $gateway->get_gateway_name()), $metadata);
        }
        $result = $gateway->create_payment_intent($amount_cents, $currency, $metadata);
        $payment = \AmeliaStay\Application\Payment\Service\OnlinePayment::pending($booking_id, $property_id, $result->payment_intent_id, $type, $amount_cents, $currency, $gateway->get_gateway_name());
        try {
            $this->repo->save($payment);
        } catch (\Throwable $exception) {
            $failure = \AmeliaStay\Application\Payment\Service\UnrecordedCharge::compensate($gateway, $result, $exception);
            throw $failure;
        }
        return $result;
    }
    /**
     * Issue a full refund for one payment and record it as a refund row.
     *
     * A payment that belongs to another property is reported as not found
     * before any gateway call.
     *
     * @param int                          $property_id           Property scope.
     * @param int                          $payment_id            Payment id.
     * @param string|array<string, string> $encrypted_credentials Gateway credentials.
     * @param int|null                     $actor_id              Admin who started the refund.
     *
     * @return RefundResult
     *
     * @throws PaymentException When no payment record exists.
     */
    public function refund_payment(int $property_id, int $payment_id, $encrypted_credentials = '', ?int $actor_id = null): RefundResult
    {
        $payment = $this->repo->find_by_id($payment_id);
        if ((($nullsafeVariable1 = $payment) ? $nullsafeVariable1->property_id : null) !== $property_id) {
            throw $this->payment_not_found();
        }
        return $this->refund_to_retained_amount($payment, 0, 'refunded', $encrypted_credentials, $actor_id);
    }
    /**
     * Issue full refunds for all refundable payments on a booking.
     *
     * @param int                          $property_id           Property scope.
     * @param int                          $booking_id            Booking id.
     * @param string|array<string, string> $encrypted_credentials Gateway credentials.
     * @param int|null                     $actor_id              Admin who started the refund.
     *
     * @return BookingRefundResult
     *
     * @throws PaymentException When no refundable payment exists.
     */
    public function refund_booking(int $property_id, int $booking_id, $encrypted_credentials = '', ?int $actor_id = null): BookingRefundResult
    {
        return $this->settle_payment_for_booking($property_id, $booking_id, 0, 'refunded', $encrypted_credentials, $actor_id);
    }
    /**
     * Settle booking payments by retaining a target amount and refunding the remainder.
     *
     * @param int                          $property_id            Property scope.
     * @param int                          $booking_id             Booking id.
     * @param int                          $retained_amount_cents  Target retained amount.
     * @param string                       $settlement_reason      Settlement reason key.
     * @param string|array<string, string> $encrypted_credentials Gateway credentials.
     * @param int|null                     $actor_id               Admin who started the settlement; null for system.
     * @param int[]                        $left_out_payment_ids   Payments this settlement leaves alone, for example
     *                                                             those of a gateway that cannot refund now.
     *
     * @return BookingRefundResult Updated booking refund result.
     *
     * @throws PaymentException When no refundable payment exists.
     */
    public function settle_payment_for_booking(int $property_id, int $booking_id, int $retained_amount_cents, string $settlement_reason, $encrypted_credentials = '', ?int $actor_id = null, array $left_out_payment_ids = array()): BookingRefundResult
    {
        $payments = \array_filter($this->repo->find_refundable_by_booking_id($property_id, $booking_id), static fn(Payment $payment): bool => !\in_array((int) $payment->id, $left_out_payment_ids, \true));
        if (array() === $payments) {
            throw $this->payment_not_found();
        }
        return $this->settle_payments($property_id, $booking_id, $payments, $retained_amount_cents, $settlement_reason, $encrypted_credentials, $actor_id);
    }
    /**
     * Find a payment by booking id for read-only REST responses.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @return Payment|null Payment or null.
     */
    public function find_payment_for_booking(int $property_id, int $booking_id): ?Payment
    {
        return $this->repo->find_by_booking_id($property_id, $booking_id);
    }
    /**
     * Find payment by id.
     *
     * @param int $payment_id Payment id.
     */
    public function find_payment(int $payment_id): ?Payment
    {
        return $this->repo->find_by_id($payment_id);
    }
    /**
     * Summarize payments for a booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     */
    public function summarize_booking_payments(int $property_id, int $booking_id): BookingPaymentSummary
    {
        return $this->repo->summarize_for_booking($property_id, $booking_id);
    }
    /**
     * Resolve a gateway by its explicit persisted key.
     *
     * @param string $gateway_name Gateway key.
     *
     * @throws PaymentException When gateway is unknown.
     */
    private function resolve_gateway(string $gateway_name): PaymentGatewayInterface
    {
        $descriptor = $this->gateways->get($gateway_name);
        if (null !== $descriptor) {
            return $descriptor->adapter();
        }
        throw new PaymentException(\esc_html__('Payment gateway is not configured.', 'amelia-stay'), 'ameliastay_payment_gateway_not_configured', 422);
    }
    /**
     * Resolve gateway transaction ID used by refund endpoint.
     *
     * @param Payment $payment Payment entity.
     *
     * A gateway refunds its transaction or its capture (PaymentGatewayDescriptor::$refund_by_transaction_id).
     *
     * @throws PaymentException When the ID the gateway refunds is missing.
     */
    private function resolve_refund_transaction_id(Payment $payment): string
    {
        $transaction_id = $this->gateways->get($payment->gateway)->refund_by_transaction_id ?? \false ? $payment->gateway_transaction_id : $payment->gateway_charge_id;
        if (null === $transaction_id || '' === $transaction_id) {
            throw new PaymentException(\esc_html__('Refund cannot be processed because the gateway capture ID is missing.', 'amelia-stay'), 'ameliastay_payment_missing_gateway_charge_id', 422);
        }
        return $transaction_id;
    }
    /**
     * Refund enough of a payment to reach a target retained amount.
     *
     * The refund is written as its own ledger row; the payment only keeps
     * the settlement outcome (retained amount and reason).
     *
     * @param Payment                      $payment                Payment entity.
     * @param int                          $retained_amount_cents  Target retained amount.
     * @param string                       $settlement_reason      Reason key.
     * @param string|array<string, string> $encrypted_credentials Gateway credentials.
     * @param int|null                     $actor_id               Admin who started the refund.
     *
     * @return RefundResult
     */
    private function refund_to_retained_amount(Payment $payment, int $retained_amount_cents, string $settlement_reason, $encrypted_credentials, ?int $actor_id = null): RefundResult
    {
        $payment->assert_refundable();
        $retained_target = \min(\max(0, $retained_amount_cents), $payment->refundable_balance());
        $refund_due = $payment->refundable_balance() - $retained_target;
        $reason = $this->normalize_settlement_reason($settlement_reason);
        if (0 === $refund_due) {
            $payment->settlement = new PaymentSettlement($retained_target, $reason);
            $this->repo->save($payment);
            return new RefundResult('', 0, $payment->effective_status());
        }
        $gateway = $this->resolve_gateway($payment->gateway);
        $gateway_credentials = $this->credentials_for_payment($payment, $encrypted_credentials);
        if ('' !== $gateway_credentials) {
            $gateway->set_credentials($gateway_credentials);
        }
        $result = $this->request_refund($payment, $gateway, $refund_due, $actor_id);
        if ($this->ledger->already_recorded($result)) {
            return $result;
        }
        $refund = $this->ledger->apply($payment, $result, $retained_target, $reason, $actor_id);
        $this->ledger->persist($payment, $refund);
        return $result;
    }
    /**
     * Ask the gateway for the refund under an idempotency key, recording a refusal.
     *
     * The key is the payment, its refundable balance, the amount and the number of
     * failed refunds so far, all read before the call. Two requests that try the
     * same refund at the same time (a double submit, or a request that takes over an
     * abandoned lock while the first still waits on the gateway) send the same key,
     * so the gateway makes one refund and returns it to both. A recorded refund
     * changes the balance and a recorded refusal changes the failure count, so the
     * next attempt gets a new key. When the outcome is unknown (no reply, 5xx)
     * nothing is recorded and a retry replays the same key, which is what keeps it
     * from refunding twice.
     *
     * @param Payment                 $payment    Payment being refunded.
     * @param PaymentGatewayInterface $gateway    Gateway of the payment.
     * @param int                     $refund_due Amount to refund.
     * @param int|null                $actor_id   Admin who started the refund.
     *
     * @throws PaymentException When the gateway refuses, or the outcome is unknown.
     */
    private function request_refund(Payment $payment, PaymentGatewayInterface $gateway, int $refund_due, ?int $actor_id): RefundResult
    {
        $key = \sprintf('amst-refund-%d-%d-%d-%d', (int) $payment->id, $payment->refundable_balance(), $refund_due, $this->repo->get_failed_refund_count((int) $payment->id));
        try {
            $result = $gateway->refund($this->resolve_refund_transaction_id($payment), $refund_due, $payment->currency, $key);
        } catch (PaymentException $exception) {
            if (PaymentException::REFUND_DECLINED === $exception->get_error_code()) {
                $this->ledger->persist($payment, $payment->refund_record(new RefundResult('', $refund_due, PaymentStatus::Failed()), $actor_id));
            }
            throw $exception;
        }
        if (PaymentStatus::Failed() === $result->resulting_status) {
            if (!$this->ledger->already_recorded($result)) {
                $this->ledger->persist($payment, $payment->refund_record($result, $actor_id));
            }
            throw new PaymentException(\esc_html__('Refund was declined by the payment gateway.', 'amelia-stay'), 'ameliastay_refund_gateway_declined', 502);
        }
        return $result;
    }
    /**
     * Settle a list of payments for a booking.
     *
     * @param int                          $property_id             Property scope.
     * @param int                          $booking_id              Booking id.
     * @param Payment[]                    $payments                Refundable payments, newest first.
     * @param int                          $retained_amount_cents   Target retained amount.
     * @param string                       $settlement_reason       Settlement reason.
     * @param string|array<string, string> $encrypted_credentials Gateway credentials.
     * @param int|null                     $actor_id               Admin who started the settlement.
     */
    private function settle_payments(int $property_id, int $booking_id, array $payments, int $retained_amount_cents, string $settlement_reason, $encrypted_credentials, ?int $actor_id): BookingRefundResult
    {
        // Retention is allocated newest first by RetentionAllocator (the same split the settlement preview shows);
        // refund_to_retained_amount() then refunds whatever each payment does not keep.
        $payments = \array_values($payments);
        $retained = RetentionAllocator::retained_per_payment(\array_map(static fn(Payment $payment): int => $payment->refundable_balance(), $payments), $retained_amount_cents);
        $amount_refunded = 0;
        $lines = array();
        foreach ($payments as $index => $payment) {
            $result = $this->refund_to_retained_amount($payment, $retained[$index], $settlement_reason, $encrypted_credentials, $actor_id);
            $amount_refunded += $result->amount_refunded_cents;
            $lines[] = $this->refund_line_from_payment($payment, $result);
        }
        return new BookingRefundResult($booking_id, $amount_refunded, $this->repo->summarize_for_booking($property_id, $booking_id), $lines);
    }
    /**
     * Resolve credentials for a payment gateway.
     *
     * @param Payment                     $payment               Payment entity.
     * @param string|array<string,string> $encrypted_credentials Credentials.
     */
    private function credentials_for_payment(Payment $payment, $encrypted_credentials): string
    {
        if (\is_array($encrypted_credentials)) {
            return (string) ($encrypted_credentials[$payment->gateway] ?? '');
        }
        return $encrypted_credentials;
    }
    /**
     * Build per-payment refund line.
     *
     * @param Payment      $payment Payment entity.
     * @param RefundResult $result  Gateway result.
     */
    private function refund_line_from_payment(Payment $payment, RefundResult $result): PaymentRefundLine
    {
        return new PaymentRefundLine((int) $payment->id, $result->refund_id, $result->amount_refunded_cents, $payment->refunded_amount_cents, $payment->settlement->retained_amount_cents, $payment->settlement->reason, $payment->effective_status());
    }
    /**
     * Payment not found exception.
     */
    private function payment_not_found(): PaymentException
    {
        return new PaymentException(\esc_html__('No payment record found for this booking.', 'amelia-stay'), 'ameliastay_payment_not_found', 404);
    }
    /**
     * Normalize settlement reason for storage.
     *
     * @param string $reason Raw reason.
     */
    private function normalize_settlement_reason(string $reason): string
    {
        $normalized = \preg_replace('/[^a-z0-9_\-]/', '', \strtolower($reason));
        if (null === $normalized) {
            return 'none';
        }
        return '' !== $normalized ? $normalized : 'none';
    }
}
