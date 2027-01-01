<?php

/**
 * Records a charge taken at once around the gateway call.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Port\ImmediateChargeGatewayInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\ChargeAttempt;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
/**
 * A gateway that charges at once (Square) gets its pending payment row, with the charge's
 * idempotency key, before it is called. The row then gets the gateway's payment ID when the
 * gateway answers. When the answer is lost the row stays pending without an ID, the booking
 * is kept, and PendingBookingPaymentCleanupTask looks the charge up at the gateway.
 */
final class ImmediateChargeRecorder
{
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $repo;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface $repo Payment persistence.
     */
    public function __construct(PaymentRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }
    /**
     * Store the attempt, charge, and store the gateway's payment ID.
     *
     * @param ImmediateChargeGatewayInterface $gateway  Gateway with credentials set.
     * @param Payment                         $attempt  Unsaved pending payment for the charge.
     * @param array<string, mixed>            $metadata Gateway metadata, booking_id included.
     *
     * @throws \Throwable When another attempt of the booking is unresolved, the attempt cannot be
     *                    stored (nothing was charged), the gateway fails, or the payment ID cannot
     *                    be stored (the charge is refunded first).
     */
    public function charge(ImmediateChargeGatewayInterface $gateway, Payment $attempt, array $metadata): PaymentIntentResult
    {
        $attempt->idempotency_key = $gateway->charge_key($metadata);
        $row = $this->store_attempt($attempt);
        try {
            $result = $gateway->create_payment_intent($row->amount_cents, $row->currency, $metadata);
        } catch (\Throwable $exception) {
            $this->close_refused_attempt($gateway, $row, $exception);
            throw $exception;
        }
        try {
            $this->repo->save($row->with_gateway_transaction_id($result->payment_intent_id));
        } catch (\Throwable $exception) {
            // The row stays pending without the ID; a refunded charge is expired by the cleanup.
            $failure = \AmeliaStay\Application\Payment\Service\UnrecordedCharge::compensate($gateway, $result, $exception);
            throw $failure;
        }
        return $result;
    }
    /**
     * Whether a booking has a charge attempt whose outcome is still unknown.
     *
     * Such a booking must not be discarded: the guest may have paid for it. A lookup that fails
     * answers false, so the checkout is discarded as before.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking.
     */
    public function has_unresolved_attempt(int $property_id, int $booking_id): bool
    {
        try {
            $payments = $this->repo->find_all_by_booking_id($property_id, $booking_id);
        } catch (\Throwable $exception) {
            unset($exception);
            return \false;
        }
        return array() !== \array_filter($payments, array(ChargeAttempt::class, 'is_unresolved'));
    }
    /**
     * Insert the attempt, or reuse the row of the same attempt (same key) from a repeated request.
     *
     * @param Payment $attempt Unsaved attempt with its key.
     *
     * @throws PaymentException When another attempt of the booking is unresolved.
     */
    private function store_attempt(Payment $attempt): Payment
    {
        $key = (string) $attempt->idempotency_key;
        foreach ($this->repo->find_all_by_booking_id($attempt->property_id, $attempt->booking_id) as $payment) {
            if (ChargeAttempt::is_unresolved($payment) && $key !== $payment->idempotency_key) {
                // A new key would be a second charge while the first may have taken the money.
                throw new PaymentException(\esc_html__('A payment for this booking is still being confirmed. Please wait before paying again.', 'amelia-stay'), 'ameliastay_payment_attempt_unresolved', 409);
            }
        }
        $existing = $this->repo->find_by_idempotency_key($key);
        if (null !== $existing && $existing->booking_id === $attempt->booking_id) {
            return $existing;
        }
        $this->repo->save($attempt);
        return $attempt;
    }
    /**
     * Mark the attempt failed when the gateway certainly made no charge, so the checkout can
     * be discarded. An unknown outcome keeps the row pending for the cleanup task.
     *
     * @param ImmediateChargeGatewayInterface $gateway   Gateway.
     * @param Payment                         $row       Stored attempt.
     * @param \Throwable                      $exception Gateway failure.
     */
    private function close_refused_attempt(ImmediateChargeGatewayInterface $gateway, Payment $row, \Throwable $exception): void
    {
        if ($gateway->charge_outcome_unknown($exception) || !$row->mark_failed()) {
            return;
        }
        try {
            $this->repo->save($row);
        } catch (\Throwable $ignored) {
            // Still pending: the booking is kept and the cleanup task expires it when it finds no charge.
            unset($ignored);
        }
    }
}
