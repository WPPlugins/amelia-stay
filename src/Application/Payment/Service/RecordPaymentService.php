<?php

/**
 * Records payments already received by staff.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Application\Payment\DTO\RecordPaymentRequest;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\PaymentType;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
/** Persists the payment and audit atomically without changing booking status. */
final class RecordPaymentService
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var PaymentRepositoryInterface
     * @readonly
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BookingAuditLogRepositoryInterface
     * @readonly
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * @var TransactionManagerInterface
     * @readonly
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var CalendarBookingPaymentSummaryService
     * @readonly
     */
    private CalendarBookingPaymentSummaryService $summaries;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface           $bookings Booking storage and locks.
     * @param PaymentRepositoryInterface           $payments Payment storage.
     * @param BookingAuditLogRepositoryInterface   $audit_logs Audit storage.
     * @param TransactionManagerInterface          $transactions Transaction boundary.
     * @param CalendarBookingPaymentSummaryService $summaries  Shared balance rule (stay total or recorded fees).
     */
    public function __construct(BookingRepositoryInterface $bookings, PaymentRepositoryInterface $payments, BookingAuditLogRepositoryInterface $audit_logs, TransactionManagerInterface $transactions, CalendarBookingPaymentSummaryService $summaries)
    {
        $this->bookings = $bookings;
        $this->payments = $payments;
        $this->audit_logs = $audit_logs;
        $this->transactions = $transactions;
        $this->summaries = $summaries;
    }
    /**
     * Record or replay one submission under the booking lock.
     * Persistence and transaction failures are rethrown unchanged.
     *
     * @param RecordPaymentRequest $request Validated staff input.
     * @return int Payment identifier.
     * @throws PaymentException When the booking does not exist or validation fails.
     */
    public function record(RecordPaymentRequest $request): int
    {
        $this->transactions->begin();
        try {
            $booking = $this->bookings->find_by_id_for_update($request->property_id, $request->booking_id);
            if (null === $booking) {
                throw new PaymentException('Booking not found.', 'ameliastay_booking_not_found', 404);
            }
            $existing = $this->replayed_payment($request);
            if (null !== $existing) {
                $this->assert_replay_matches($existing, $request);
                $this->transactions->commit();
                return (int) $existing->id;
            }
            $this->assert_recordable($booking, $request);
            $payment = $this->received_transfer($request) ?? $this->create_payment($request);
            $this->payments->save($payment);
            $this->audit_logs->append(new BookingAuditLog($request->booking_id, $request->property_id, AuditEvent::PAYMENT_SUCCEEDED, ActorType::admin(), $request->actor_id, array('payment_id' => $payment->id, 'amount_cents' => $payment->amount_cents, 'currency' => $payment->currency, 'gateway' => $payment->gateway, 'reference' => $request->reference)));
            $this->transactions->commit();
            return (int) $payment->id;
        } catch (\Throwable $exception) {
            try {
                $this->transactions->rollback();
            } catch (\Throwable $exception2) {
                throw $exception;
            }
            throw $exception;
        }
    }
    /**
     * Reject invalid amounts, methods and changed booking state.
     *
     * @param Booking              $booking Locked booking.
     * @param RecordPaymentRequest $request Staff input.
     * @throws PaymentException When the payment cannot be recorded.
     */
    private function assert_recordable(Booking $booking, RecordPaymentRequest $request): void
    {
        if (!$booking->status->accepts_recorded_payment()) {
            throw new PaymentException('Payments can only be recorded for confirmed, checked-in, cancelled or no-show bookings.', 'ameliastay_record_payment_status', 409);
        }
        if (!in_array($request->method, array('cash', 'external_terminal', 'bank_transfer'), \true) || strtolower($request->currency) !== strtolower($booking->financials->get_currency())) {
            throw new PaymentException('Payment method or currency is invalid.', 'ameliastay_record_payment_invalid', 422);
        }
        $balance = $this->summaries->for_booking($booking)->balance_due_cents;
        if ($request->amount_cents <= 0 || $request->amount_cents > $balance) {
            throw new PaymentException('Amount must be greater than zero and no greater than the outstanding balance.', 'ameliastay_record_payment_amount', 409);
        }
        if (null !== $request->details->received_at && $request->details->received_at > new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
            throw new PaymentException('The received date cannot be in the future.', 'ameliastay_record_payment_received_at', 422);
        }
    }
    /**
     * Check that a retry represents the same payment.
     *
     * @param Payment              $payment Original payment.
     * @param RecordPaymentRequest $request Retry input.
     * @throws PaymentException When a submission identifier was reused.
     */
    private function assert_replay_matches(Payment $payment, RecordPaymentRequest $request): void
    {
        $matches = $payment->property_id === $request->property_id && $payment->booking_id === $request->booking_id && $payment->amount_cents === $request->amount_cents && strtolower($request->currency) === $payment->currency && $payment->gateway === $request->method && ($payment->entry->reference ?? '') === $request->reference && PaymentKind::Payment() === $payment->kind && PaymentStatus::Succeeded() === $payment->status;
        if (!$matches) {
            throw new PaymentException('This submission has already recorded a different payment. Reopen the payment dialog.', 'ameliastay_record_payment_reused', 409);
        }
    }
    /**
     * Pending transfers offered by the booking payment form.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id Booking identifier.
     * @return list<array{id:int,amount_cents:int,currency:string,due_date:string|null}>
     * @throws PaymentException When the booking is outside the property.
     */
    public function pending_transfers(int $property_id, int $booking_id): array
    {
        $booking = $this->bookings->find_by_id($booking_id);
        if (null === $booking || $booking->property_id !== $property_id) {
            throw new PaymentException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        return \array_map(static fn(Payment $payment): array => array('id' => (int) $payment->id, 'amount_cents' => $payment->amount_cents, 'currency' => $payment->currency, 'due_date' => $payment->entry->due_date), $this->pending_payments($property_id, $booking_id));
    }
    /**
     * Read expected transfers, excluding refunds and other methods.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id Booking identifier.
     * @return list<Payment>
     */
    private function pending_payments(int $property_id, int $booking_id): array
    {
        return \array_values(\array_filter($this->payments->find_all_by_booking_id($property_id, $booking_id), static fn(Payment $payment): bool => PaymentKind::Payment() === $payment->kind && PaymentMethod::BankTransfer() === $payment->method && PaymentStatus::Pending() === $payment->status));
    }
    /**
     * Find a prior completion before checking the remaining balance.
     *
     * @param RecordPaymentRequest $request Staff input.
     * @throws PaymentException When a non-transfer selects an expected transfer.
     */
    private function replayed_payment(RecordPaymentRequest $request): ?Payment
    {
        if (null === $request->details->pending_payment_id) {
            return $this->payments->find_by_idempotency_key($request->request_id);
        }
        if ('bank_transfer' !== $request->method) {
            throw new PaymentException('Only bank transfers can confirm an expected payment.', 'ameliastay_record_payment_invalid', 422);
        }
        $payment = $this->payments->find_by_id($request->details->pending_payment_id);
        return PaymentStatus::Succeeded() === (($nullsafeVariable1 = $payment) ? $nullsafeVariable1->status : null) ? $payment : null;
    }
    /**
     * Confirm the explicitly selected transfer under the booking lock.
     *
     * @param RecordPaymentRequest $request Staff input.
     * @throws PaymentException When the selection is stale or an expected transfer was omitted.
     */
    private function received_transfer(RecordPaymentRequest $request): ?Payment
    {
        $selected = $request->details->pending_payment_id;
        if ('bank_transfer' !== $request->method && null === $selected) {
            return null;
        }
        $pending = $this->pending_payments($request->property_id, $request->booking_id);
        if ('bank_transfer' === $request->method) {
            foreach ($pending as $payment) {
                if ($payment->id === $selected && strtolower($request->currency) === $payment->currency) {
                    $payment = $payment->with_expected_amount($request->amount_cents);
                    $payment->mark_received($request->details->received_at ?? new DateTimeImmutable('now', new DateTimeZone('UTC')), $request->reference, $request->details->note, $request->actor_id);
                    return $payment;
                }
            }
            if (null === $selected && array() === $pending) {
                return null;
            }
        }
        throw new PaymentException(\esc_html__('The expected bank transfer has changed. Reopen the payment dialog and select the transfer to mark as received.', 'amelia-stay'), 'ameliastay_record_payment_transfer_changed', 409);
    }
    /**
     * Build a settled payment without contacting a gateway.
     *
     * @param RecordPaymentRequest $request Staff input.
     */
    private function create_payment(RecordPaymentRequest $request): Payment
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $payment = new Payment($request->booking_id, null, null, PaymentStatus::Succeeded(), PaymentType::PayAtProperty(), $request->amount_cents, strtolower($request->currency), $now, $now);
        $payment->property_id = $request->property_id;
        $payment->gateway = $request->method;
        $payment->method = PaymentMethod::from($request->method);
        $payment->idempotency_key = $request->request_id;
        $payment->recorded_by = $request->actor_id;
        $payment->entry = new ManualEntry('' !== $request->reference ? $request->reference : null, '' !== $request->details->note ? $request->details->note : null, $request->details->received_at ?? $now);
        return $payment;
    }
}
