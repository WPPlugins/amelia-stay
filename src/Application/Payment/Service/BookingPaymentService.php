<?php

/**
 * Applies reported payment outcomes to bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentFailureWriterInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\GatewayCapturePolicy;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\CapturedPayment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Applies a payment outcome (captured, failed, expired) to the payment and its booking. Every gateway
 * and the cleanup of abandoned payments report their outcomes here.
 */
final class BookingPaymentService
{
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var BookingPaymentAuditService
     */
    private \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit;
    /**
     * @var CaptureInventoryGate
     */
    private \AmeliaStay\Application\Payment\Service\CaptureInventoryGate $gate;
    /**
     * @var PaymentGatewayRegistry
     */
    private \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways;
    /**
     * @var PaymentFailureWriterInterface|null
     */
    private ?PaymentFailureWriterInterface $failures = null;
    /**
     * @var ConfirmationRoomAutoAssigner|null
     */
    private ?ConfirmationRoomAutoAssigner $room_assigner = null;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface         $payments     Payments persistence.
     * @param BookingRepositoryInterface         $bookings     Bookings persistence.
     * @param LoggerInterface                    $logger       Logger.
     * @param TransactionManagerInterface        $transactions DB transactions.
     * @param BookingPaymentAuditService         $audit Booking payment audit writer.
     * @param CaptureInventoryGate               $gate Decides whether an unconfirmed booking still has a unit.
     * @param PaymentGatewayRegistry             $gateways Registered amount policies.
     * @param PaymentFailureWriterInterface|null $failures Conditional failure write; without it the
     *                                                     row is read again under the booking lock and saved.
     * @param ConfirmationRoomAutoAssigner|null  $room_assigner Confirmation assignment.
     */
    public function __construct(PaymentRepositoryInterface $payments, BookingRepositoryInterface $bookings, LoggerInterface $logger, TransactionManagerInterface $transactions, \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit, \AmeliaStay\Application\Payment\Service\CaptureInventoryGate $gate, \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways, ?PaymentFailureWriterInterface $failures = null, ?ConfirmationRoomAutoAssigner $room_assigner = null)
    {
        $this->payments = $payments;
        $this->bookings = $bookings;
        $this->logger = $logger;
        $this->transactions = $transactions;
        $this->audit = $audit;
        $this->gate = $gate;
        $this->gateways = $gateways;
        $this->failures = $failures;
        $this->room_assigner = $room_assigner;
    }
    /**
     * Record gateway evidence without reviving bookings that already left inventory.
     *
     * @param int             $payment_id Payment ID.
     * @param CapturedPayment $captured Gateway money evidence.
     */
    public function on_payment_captured(int $payment_id, CapturedPayment $captured): void
    {
        $this->record_capture($payment_id, $captured, $captured->charge_id);
    }
    /**
     * Whether a booking has a charge attempt (Square) whose outcome is still unknown, so a
     * failed checkout must keep the booking for the cleanup task to reconcile.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     */
    public function has_unresolved_charge(int $property_id, int $booking_id): bool
    {
        return (new \AmeliaStay\Application\Payment\Service\ImmediateChargeRecorder($this->payments))->has_unresolved_attempt($property_id, $booking_id);
    }
    /**
     * Record a payment the gateway completed while the checkout created it (Square charges the
     * guest's token at once) and return the booking as it is now.
     *
     * The money is taken either way: when recording fails, the cleanup task records it on its
     * next run, so the guest still gets the booking.
     *
     * @param Booking             $booking Committed checkout.
     * @param string              $gateway Gateway key.
     * @param PaymentIntentResult $intent  Completed payment, with its charge ID.
     */
    public function confirm_completed_checkout(Booking $booking, string $gateway, PaymentIntentResult $intent): Booking
    {
        try {
            $payment = $this->payments->find_by_gateway_transaction_id($intent->payment_intent_id, $gateway);
            if (null !== (($nullsafeVariable1 = $payment) ? $nullsafeVariable1->id : null)) {
                $this->record_capture($payment->id, new CapturedPayment($intent->amount_cents, $intent->currency, $intent->charge_id), $intent->charge_id);
            }
        } catch (\Throwable $exception) {
            $this->logger->error('BookingPaymentService: a payment completed at checkout was not recorded; the cleanup task records it.', array('booking_id' => $booking->id, 'gateway' => $gateway, 'error' => $exception->getMessage()));
            return $booking;
        }
        // The capture is committed: a failed re-read must not turn a paid checkout into an error.
        try {
            return $this->bookings->find_by_id((int) $booking->id) ?? $booking;
        } catch (\Throwable $exception) {
            return $booking;
        }
    }
    /**
     * Record completed captures whose amount could not be read.
     *
     * @param int         $payment_id Payment ID.
     * @param string|null $charge_id Capture identifier.
     */
    public function on_payment_capture_unverified(int $payment_id, ?string $charge_id): void
    {
        $this->record_capture($payment_id, null, $charge_id);
    }
    /**
     * Lock the current booking state and atomically record capture, restoration and audit.
     *
     * A payment already marked failed is recorded like a pending one (AMST-232): the gateway
     * took the money, so the row becomes succeeded and the booking follows the same rules.
     *
     * Lock order: accommodation type, booking row, payment row. The type lock is the first
     * statement of the transaction, so the booking is read once before it to know the type.
     *
     * @param int                  $payment_id Payment ID.
     * @param CapturedPayment|null $captured Readable evidence, when supplied.
     * @param string|null          $charge_id Capture identifier.
     * @throws \Throwable Re-thrown after rollback.
     */
    private function record_capture(int $payment_id, ?CapturedPayment $captured, ?string $charge_id): void
    {
        $payment = $this->payments->find_by_id($payment_id);
        if (!$this->accepts_success_callback($payment)) {
            return;
        }
        // Read outside the transaction: a plain read inside it, before the type lock, would fix
        // what the transaction can see and hide a booking committed while it waits for the lock.
        $candidate = $this->bookings->find_by_id($payment->booking_id);
        $this->transactions->begin();
        try {
            $this->gate->lock_for($candidate);
            $booking = $this->bookings->find_by_id_for_update($payment->property_id, $payment->booking_id) ?? $this->bookings->restore_discarded_as_cancelled($payment->property_id, $payment->booking_id);
            $payment = $this->payments->find_by_id($payment_id);
            if (!$this->accepts_success_callback($payment)) {
                $this->transactions->commit();
                return;
            }
            [$matched, $recorded] = $this->persist_capture_evidence($payment, $captured, $charge_id);
            $outcome = $this->apply_booking_outcome($booking, $recorded, $matched, $candidate);
            $this->transactions->commit();
        } catch (\Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
        if (\AmeliaStay\Application\Payment\Service\CaptureOutcome::Confirmed() === $outcome) {
            \do_action('ameliastay_booking_confirmed', $booking);
        } elseif (\in_array($outcome, array(\AmeliaStay\Application\Payment\Service\CaptureOutcome::CapturedAfterCancellation(), \AmeliaStay\Application\Payment\Service\CaptureOutcome::CapturedAfterHoldExpired()), \true)) {
            \do_action('ameliastay_payment_captured_for_lost_booking', $booking, $recorded, $outcome->value, $captured);
        }
    }
    /**
     * Whether a payment row can still accept a success callback: pending, or an online payment
     * marked failed. A row already captured, refunded or voided makes the callback a repeat.
     *
     * @param Payment|null $payment Payment row.
     * @phpstan-assert-if-true Payment $payment
     */
    private function accepts_success_callback(?Payment $payment): bool
    {
        return null !== $payment && GatewayCapturePolicy::accepts($payment);
    }
    /**
     * Store the evidence outcome and return whether it matches the original expectation.
     *
     * @param Payment              $expected Original pending payment.
     * @param CapturedPayment|null $captured Readable gateway evidence.
     * @param string|null          $charge_id Capture identifier.
     * @return array{bool,Payment} Match flag and recorded payment.
     */
    private function persist_capture_evidence(Payment $expected, ?CapturedPayment $captured, ?string $charge_id): array
    {
        $same_currency = null !== $captured && \strtolower($expected->currency) === \strtolower($captured->currency);
        // Compared as the gateway charges them: JPY 14974 and 15000 hundredths are both ¥150.
        $policy = $this->gateways->amount_policy($expected->gateway, $expected->currency);
        $matched = $same_currency && $policy->same_charge($expected->amount_cents, $captured->amount_cents);
        // A matching capture keeps the amount asked for; any other is recorded as captured.
        $recorded = $same_currency && !$matched ? $expected->with_captured_amount($captured->amount_cents) : $expected;
        if (PaymentStatus::Failed() === $expected->status) {
            $this->logger->warning('BookingPaymentService: the gateway captured a payment that was marked failed; recording it.', array('booking_id' => $expected->booking_id, 'payment_id' => $expected->id, 'gateway' => $expected->gateway));
        }
        $this->persist_succeeded_payment($recorded, $charge_id);
        if ($matched) {
            $this->audit->append_payment_outcome($recorded, AuditEvent::PAYMENT_SUCCEEDED);
            return array(\true, $recorded);
        }
        if (null === $captured) {
            $this->audit->append_payment_outcome($recorded, AuditEvent::PAYMENT_AMOUNT_UNVERIFIED);
        } else {
            $this->audit->append_amount_mismatch($expected, $captured);
        }
        $this->logger->error('BookingPaymentService: captured payment amount or currency could not be verified.', array('booking_id' => $expected->booking_id, 'payment_id' => $expected->id, 'expected' => $expected->amount_cents, 'expected_currency' => $expected->currency, 'captured' => ($nullsafeVariable2 = $captured) ? $nullsafeVariable2->amount_cents : null, 'currency' => ($nullsafeVariable3 = $captured) ? $nullsafeVariable3->currency : null));
        return array(\false, $recorded);
    }
    /**
     * Confirm only matching pending/tentative bookings that still have a unit; flag late captures for staff.
     *
     * @param Booking|null $booking Current locked booking, if still stored.
     * @param Payment      $payment Captured payment.
     * @param bool         $matched Whether the gateway evidence matches.
     * @param Booking|null $candidate Booking as read before the transaction, whose accommodation type was locked.
     *
     * @throws \RuntimeException When the accommodation type of a booking that awaits its payment is not locked; the caller rolls back.
     */
    private function apply_booking_outcome(?Booking $booking, Payment $payment, bool $matched, ?Booking $candidate): \AmeliaStay\Application\Payment\Service\CaptureOutcome
    {
        if (null === $booking) {
            $this->logger->warning('BookingPaymentService: booking not found for recorded capture.', array('booking_id' => $payment->booking_id));
            return \AmeliaStay\Application\Payment\Service\CaptureOutcome::None();
        }
        if (\in_array($booking->status->value(), array('cancelled', 'no_show'), \true)) {
            $this->audit->append_payment_outcome($payment, AuditEvent::PAYMENT_CAPTURED_AFTER_CANCELLATION);
            $this->logger->error('BookingPaymentService: payment captured after booking cancellation.', array('booking_id' => $payment->booking_id, 'payment_id' => $payment->id, 'booking_status' => $booking->status->value()));
            return \AmeliaStay\Application\Payment\Service\CaptureOutcome::CapturedAfterCancellation();
        }
        if (!$matched || !$this->gate->awaits_confirmation($booking)) {
            return \AmeliaStay\Application\Payment\Service\CaptureOutcome::None();
        }
        if (!$this->gate->locked_type_of($candidate, $booking)) {
            // The lock was taken for the booking as it was read before the transaction. It does
            // not cover this booking when that read failed, or when staff moved a tentative
            // booking to another type in between. Without the lock the inventory cannot be
            // trusted: nothing is recorded and the next report of the payment retries.
            throw new \RuntimeException('The accommodation type was not locked for a booking that awaits its payment.');
        }
        if (\AmeliaStay\Application\Payment\Service\CaptureInventory::Taken() === $this->gate->inventory_for($booking)) {
            $this->cancel_without_unit($booking, $payment);
            return \AmeliaStay\Application\Payment\Service\CaptureOutcome::CapturedAfterHoldExpired();
        }
        $booking->confirm();
        $this->bookings->save($booking);
        $this->audit->append_booking_confirmed($booking, $payment);
        ($nullsafeVariable4 = $this->room_assigner) ? $nullsafeVariable4->assign_if_enabled($booking) : null;
        return \AmeliaStay\Application\Payment\Service\CaptureOutcome::Confirmed();
    }
    /**
     * Cancel a paid booking whose payment hold ended and whose unit was sold meanwhile.
     *
     * The payment stays recorded as succeeded, so the booking shows a refund due. No
     * cancellation event is fired: the guest did not cancel and has just paid.
     *
     * @param Booking $booking Locked booking without a unit.
     * @param Payment $payment Captured payment.
     */
    private function cancel_without_unit(Booking $booking, Payment $payment): void
    {
        $booking->cancel('payment_hold_expired');
        $this->bookings->save($booking);
        $this->audit->append_payment_outcome($payment, AuditEvent::PAYMENT_CAPTURED_AFTER_HOLD_EXPIRED);
        $this->logger->error('BookingPaymentService: payment captured after the payment hold expired and the unit was sold; the booking was cancelled and a refund is due.', array('booking_id' => $payment->booking_id, 'payment_id' => $payment->id));
    }
    /**
     * Update payment status/capture details after successful booking confirmation.
     *
     * @param Payment     $payment          Payment entity.
     * @param string|null $gateway_charge_id Gateway capture ID.
     */
    private function persist_succeeded_payment(Payment $payment, ?string $gateway_charge_id): bool
    {
        $should_save = \false;
        $succeeded = \false;
        if (GatewayCapturePolicy::accepts($payment)) {
            $succeeded = $payment->mark_succeeded();
            $should_save = \true;
        }
        if (null !== $gateway_charge_id && '' !== $gateway_charge_id && $payment->gateway_charge_id !== $gateway_charge_id) {
            $payment->gateway_charge_id = $gateway_charge_id;
            $should_save = \true;
        }
        if ($should_save) {
            $this->payments->save($payment);
        }
        return $succeeded;
    }
    /**
     * Record payment failure; booking remains pending for cleanup task.
     *
     * Idempotent: only pending payments fail; any other status is left unchanged.
     *
     * @param int $payment_id Payment primary key.
     *
     * @throws \Throwable When payment persistence or audit storage fails.
     */
    public function on_payment_failed(int $payment_id): void
    {
        $this->on_payment_failed_for_payment($payment_id);
    }
    /**
     * Record payment failure for a specific payment row.
     *
     * @param int $payment_id Payment primary key.
     *
     * @throws \Throwable When payment persistence or audit storage fails.
     */
    public function on_payment_failed_for_payment(int $payment_id): void
    {
        $payment = $this->payments->find_by_id($payment_id);
        if (null === $payment || PaymentStatus::Pending() !== $payment->status) {
            return;
        }
        $this->transactions->begin();
        try {
            // Same lock order as the capture path (booking first, then the payment row).
            $this->bookings->find_by_id_for_update($payment->property_id, $payment->booking_id);
            if (!$this->write_failure($payment)) {
                $this->transactions->commit();
                return;
            }
            $this->audit->append_payment_outcome($payment, AuditEvent::PAYMENT_FAILED);
            $this->transactions->commit();
        } catch (\Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
        $this->logger->info('BookingPaymentService: payment failed.', array('booking_id' => $payment->booking_id, 'payment_id' => $payment_id));
    }
    /**
     * Write the failure only while the stored row is still pending: a capture committed
     * meanwhile, even on a discarded booking the booking lock does not cover, is never
     * overwritten.
     *
     * @param Payment $payment Payment read before the lock; marked failed when written.
     * @return bool True when the row moved from pending to failed.
     */
    private function write_failure(Payment $payment): bool
    {
        if (null !== $this->failures) {
            return $this->failures->fail_if_pending((int) $payment->id) && $payment->mark_failed();
        }
        $current = $this->payments->find_by_id((int) $payment->id);
        if (null === $current || !$current->mark_failed()) {
            return \false;
        }
        $this->payments->save($current);
        $payment->mark_failed();
        return \true;
    }
}
