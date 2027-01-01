<?php

/**
 * Records refunds staff paid out by hand.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Application\Payment\DTO\RecordRefundRequest;
use AmeliaStay\Application\Payment\DTO\RefundAdjustmentRequest;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
/**
 * A cash, terminal or bank-transfer payment is refunded by writing a completed
 * refund record under the booking lock; no gateway is contacted (AMST-184).
 *
 * The amount is capped by what is left on the payment and, while the booking
 * owes the guest money, by that refund due. A refund with nothing due reopens
 * the booking balance; on a finished stay the request can settle that reopened
 * balance with an adjustment in the same transaction (AMST-159).
 */
final class RecordRefundService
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
     * @var BookingPaymentAuditService
     * @readonly
     */
    private \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit;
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
     * @var AdjustBalanceService
     * @readonly
     */
    private \AmeliaStay\Application\Payment\Service\AdjustBalanceService $adjustments;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface           $bookings     Booking storage and locks.
     * @param PaymentRepositoryInterface           $payments     Payment ledger.
     * @param BookingPaymentAuditService           $audit        Refund audit events.
     * @param TransactionManagerInterface          $transactions Transaction boundary.
     * @param CalendarBookingPaymentSummaryService $summaries    Shared refund-due rule.
     * @param AdjustBalanceService                 $adjustments  Settles the balance a refund reopens (AMST-159).
     */
    public function __construct(BookingRepositoryInterface $bookings, PaymentRepositoryInterface $payments, \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit, TransactionManagerInterface $transactions, CalendarBookingPaymentSummaryService $summaries, \AmeliaStay\Application\Payment\Service\AdjustBalanceService $adjustments)
    {
        $this->bookings = $bookings;
        $this->payments = $payments;
        $this->audit = $audit;
        $this->transactions = $transactions;
        $this->summaries = $summaries;
        $this->adjustments = $adjustments;
    }
    /**
     * Record one refund or replay a repeated submission.
     *
     * @param RecordRefundRequest $request Validated staff input.
     * Persistence and transaction failures are rethrown unchanged after rollback.
     *
     * @return Payment Refund record.
     * @throws PaymentException When the payment is missing, outside the property or cannot take this refund.
     */
    public function record(RecordRefundRequest $request): Payment
    {
        $initial = $this->payments->find_by_id($request->payment_id);
        $this->transactions->begin();
        try {
            $booking = $this->locked_booking($request, $initial);
            $payment = $this->payments->find_by_id($request->payment_id);
            if (null === $booking || null === $payment || $payment->property_id !== $request->property_id) {
                throw new PaymentException('Payment not found.', 'ameliastay_payment_not_found', 404);
            }
            $existing = $this->payments->find_by_idempotency_key($request->request_id);
            if (null !== $existing) {
                $this->assert_replay_matches($existing, $request);
                $this->transactions->commit();
                return $existing;
            }
            $before = $this->summaries->for_booking($booking);
            $this->assert_refundable($payment, $request, $before->refund_due_cents);
            if ($request->wants_adjustment()) {
                $this->adjustments->assert_refund_can_settle($booking, $before, $request->amount_cents, $request->effective_adjustment_reason());
            }
            $refund = $this->refund_record($payment, $request);
            $this->payments->save($refund);
            $payment->count_refund($refund);
            $this->audit->append_refund($payment, $refund);
            if ($request->wants_adjustment()) {
                $this->adjustments->settle_refund(new RefundAdjustmentRequest($request->property_id, (int) $booking->id, \AmeliaStay\Application\Payment\Service\AdjustBalanceService::reopened_by($before, $request->amount_cents), $request->effective_adjustment_reason(), $request->request_id, $request->actor_id, (int) $payment->id, $refund->id), $before);
            }
            $this->transactions->commit();
            return $refund;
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
     * Manual payments of a booking that still hold money the guest can get back.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking identifier.
     * @return list<Payment> Newest first.
     * @throws PaymentException When the booking is outside the property.
     */
    public function refundable_payments(int $property_id, int $booking_id): array
    {
        $booking = $this->bookings->find_by_id($booking_id);
        if (null === $booking || $booking->property_id !== $property_id) {
            throw new PaymentException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        $payments = \array_values(\array_filter($this->payments->find_all_by_booking_id($property_id, $booking_id), static fn(Payment $payment): bool => self::holds_manual_money($payment)));
        return \array_reverse($payments);
    }
    /**
     * Whether a record is a completed manual payment with money left to return.
     *
     * @param Payment $payment Ledger record.
     */
    public static function holds_manual_money(Payment $payment): bool
    {
        return PaymentKind::Payment() === $payment->kind && PaymentStatus::Succeeded() === $payment->status && $payment->method->is_manual() && $payment->refundable_balance() > 0;
    }
    /**
     * Lock the booking before reading the payment and the booking balance.
     *
     * The initial lookup happens before begin() so it cannot establish an old
     * repeatable-read snapshot while another operation holds the booking lock.
     * A payment outside the property, or outside the booking the caller addressed,
     * finds nothing, so nothing is written.
     *
     * @param RecordRefundRequest $request Staff input.
     * @param Payment|null        $initial Payment used only to locate the booking lock.
     */
    private function locked_booking(RecordRefundRequest $request, ?Payment $initial): ?Booking
    {
        if ((($nullsafeVariable1 = $initial) ? $nullsafeVariable1->property_id : null) !== $request->property_id || null !== $request->booking_id && $initial->booking_id !== $request->booking_id) {
            return null;
        }
        return $this->bookings->find_by_id_for_update($request->property_id, $initial->booking_id);
    }
    /**
     * Reject gateway payments, gateway methods, over-refunds and future dates.
     *
     * @param Payment             $payment    Refunded payment, read under the lock.
     * @param RecordRefundRequest $request    Staff input.
     * @param int                 $refund_due What the booking owes the guest before this refund.
     * @throws PaymentException When the refund cannot be recorded.
     */
    private function assert_refundable(Payment $payment, RecordRefundRequest $request, int $refund_due): void
    {
        if (!self::holds_manual_money($payment)) {
            throw new PaymentException('Only completed cash, terminal and bank transfer payments with money left to return can be refunded this way.', 'ameliastay_record_refund_not_allowed', 409);
        }
        if (!PaymentMethod::from($request->method)->is_manual()) {
            throw new PaymentException('Refund method must be cash, external terminal or bank transfer.', 'ameliastay_record_refund_invalid', 422);
        }
        $limit = $payment->refundable_balance();
        if ($refund_due > 0) {
            $limit = \min($limit, $refund_due);
        }
        if ($request->amount_cents <= 0 || $request->amount_cents > $limit) {
            throw new PaymentException('Amount must be greater than zero and no greater than the refundable balance.', 'ameliastay_record_refund_amount', 409, array('refundable_cents' => (int) $limit));
        }
        if (null !== $request->entry->received_at && $request->entry->received_at > new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
            throw new PaymentException('The refund date cannot be in the future.', 'ameliastay_record_refund_refunded_at', 422);
        }
    }
    /**
     * Check that a retry represents the same refund.
     *
     * @param Payment             $refund  Original refund record.
     * @param RecordRefundRequest $request Retry input.
     * @throws PaymentException When a submission identifier was reused for something else.
     */
    private function assert_replay_matches(Payment $refund, RecordRefundRequest $request): void
    {
        $matches = PaymentKind::Refund() === $refund->kind && $refund->property_id === $request->property_id && $refund->parent_payment_id === $request->payment_id && $refund->amount_cents === $request->amount_cents && $refund->method->value === $request->method && ($refund->entry->reference ?? '') === ($request->entry->reference ?? '');
        if (!$matches) {
            throw new PaymentException('This submission has already recorded a different refund. Reopen the refund dialog.', 'ameliastay_record_refund_reused', 409);
        }
    }
    /**
     * Completed refund row linked to the payment, with who returned the money and how.
     *
     * @param Payment             $payment Refunded payment.
     * @param RecordRefundRequest $request Staff input.
     */
    private function refund_record(Payment $payment, RecordRefundRequest $request): Payment
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $refund = new Payment($payment->booking_id, null, null, PaymentStatus::Succeeded(), $payment->type, $request->amount_cents, $payment->currency, $now, $now);
        $refund->kind = PaymentKind::Refund();
        $refund->parent_payment_id = $payment->id;
        $refund->property_id = $payment->property_id;
        $refund->gateway = $request->method;
        $refund->method = PaymentMethod::from($request->method);
        $refund->idempotency_key = $request->request_id;
        $refund->recorded_by = $request->actor_id;
        $refund->entry = new ManualEntry($request->entry->reference, $request->entry->note, $request->entry->received_at ?? $now);
        return $refund;
    }
}
