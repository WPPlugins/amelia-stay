<?php

/**
 * Reduces what a booking owes without moving money.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\CalendarBookingPaymentSummary;
use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Application\Payment\DTO\AdjustBalanceRequest;
use AmeliaStay\Application\Payment\DTO\RefundAdjustmentRequest;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\BookingObligation;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStayVendor\Psr\Log\NullLogger;
/**
 * A balance adjustment is an immutable obligation row that lowers what the guest owes
 * (AMST-159). Collected and refunded totals stay as they are; only the balance due
 * changes. Standalone adjustments write off up to the current balance; the refund
 * variant records exactly the balance a refund on a finished stay reopens, in the
 * refund's transaction when there is one. A gateway refund the gateway leaves pending
 * parks its adjustment on the booking timeline until reconciliation confirms the refund.
 * Both are idempotent by submission id and audited as the admin who recorded them.
 */
final class AdjustBalanceService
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
     * @var BookingObligationRepositoryInterface
     * @readonly
     */
    private BookingObligationRepositoryInterface $obligations;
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
     * @var BookingBalanceAdjustmentPolicy
     * @readonly
     */
    private \AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy $policy;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface           $bookings     Booking storage and locks.
     * @param PaymentRepositoryInterface           $payments     Payment ledger, for gateway refunds.
     * @param BookingObligationRepositoryInterface $obligations  Obligation ledger.
     * @param BookingAuditLogRepositoryInterface   $audit_logs   Booking timeline.
     * @param TransactionManagerInterface          $transactions Transaction boundary.
     * @param CalendarBookingPaymentSummaryService $summaries    Balance rule.
     * @param BookingBalanceAdjustmentPolicy       $policy       Which bookings may be adjusted.
     * @param LoggerInterface|null                 $logger       Records adjustments a gateway refund left unrecorded.
     */
    public function __construct(BookingRepositoryInterface $bookings, PaymentRepositoryInterface $payments, BookingObligationRepositoryInterface $obligations, BookingAuditLogRepositoryInterface $audit_logs, TransactionManagerInterface $transactions, CalendarBookingPaymentSummaryService $summaries, \AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy $policy, ?LoggerInterface $logger = null)
    {
        $this->bookings = $bookings;
        $this->payments = $payments;
        $this->obligations = $obligations;
        $this->audit_logs = $audit_logs;
        $this->transactions = $transactions;
        $this->summaries = $summaries;
        $this->policy = $policy;
        $this->pending = new \AmeliaStay\Application\Payment\Service\PendingRefundAdjustments($audit_logs);
        $this->logger = $logger ?? new NullLogger();
    }
    /**
     * Where failures after a gateway refund are recorded.
     *
     * @var LoggerInterface
     * @readonly
     */
    private LoggerInterface $logger;
    /**
     * Adjustments parked on the timeline while their gateway refund is pending.
     *
     * @var PendingRefundAdjustments
     * @readonly
     */
    private \AmeliaStay\Application\Payment\Service\PendingRefundAdjustments $pending;
    /**
     * Write off part or all of the balance due, or replay a repeated submission.
     *
     * @param AdjustBalanceRequest $request Validated staff input.
     * Persistence and transaction failures are rethrown unchanged after rollback.
     *
     * @return BookingObligation The adjustment row.
     * @throws PaymentException When the booking is missing, cannot be adjusted or the amount is too high.
     */
    public function adjust(AdjustBalanceRequest $request): BookingObligation
    {
        return $this->transactional(function () use ($request): BookingObligation {
            $booking = $this->locked_booking($request->property_id, $request->booking_id);
            $existing = $this->replay($request->request_id, $request->booking_id, $request->amount_cents);
            if (null !== $existing) {
                return $existing;
            }
            $summary = $this->summaries->for_booking($booking);
            $this->assert_adjustable($booking, $summary, $request->amount_cents);
            return $this->record($booking, $summary->balance_due_cents, $request->amount_cents, $request->reason, $request->request_id, $request->actor_id, null, $request->payment_id);
        });
    }
    /**
     * Settle the balance a refund on a finished stay reopened.
     *
     * Runs in the caller's transaction when one is open (the manual refund), or in its
     * own once a gateway refund completed. Only the reopened part is written off, so a
     * guest who already owed money before the refund keeps owing exactly that.
     *
     * @param RefundAdjustmentRequest       $request Refund context, reopened amount and reason.
     * @param CalendarBookingPaymentSummary $before  Payment summary read before the refund was recorded.
     *
     * @return BookingObligation The adjustment row.
     * @throws PaymentException When the stay is not finished or the refund reopened nothing.
     */
    public function settle_refund(RefundAdjustmentRequest $request, CalendarBookingPaymentSummary $before): BookingObligation
    {
        return $this->transactional(function () use ($request, $before): BookingObligation {
            $booking = $this->locked_booking($request->property_id, $request->booking_id);
            $existing = $this->replay($request->request_id, $request->booking_id, $request->amount_cents);
            if (null !== $existing) {
                return $existing;
            }
            $this->assert_refund_settles($booking, $request->amount_cents, $request->reason);
            return $this->record($booking, $before->balance_due_cents + $request->amount_cents, $request->amount_cents, $request->reason, $request->request_id, $request->actor_id, $request->refund_payment_id, $request->payment_id);
        });
    }
    /**
     * Refund a gateway payment on a finished stay and write off the balance it reopens.
     *
     * The gateway call cannot join a database transaction, so the checks run before
     * it and the adjustment right after. A refund the gateway only accepted (pending)
     * does not count yet, so its adjustment waits on the timeline and is recorded by
     * reconciliation once the refund completes. If recording fails after the gateway
     * call, the refund stands, the cause is logged and the error says so; staff then
     * adjust the balance by hand.
     *
     * @param int      $property_id Property scope.
     * @param int      $payment_id  Gateway payment to refund in full.
     * @param string   $reason      Reason staff gave.
     * @param string   $request_id  Submission identifier shared with the refund.
     * @param int      $actor_id    Staff user id.
     * @param callable $refund      Performs the gateway refund and returns its response array (refund_id, status).
     *
     * @throws PaymentException When the refund cannot be settled with an adjustment.
     */
    public function refund_and_settle(int $property_id, int $payment_id, string $reason, string $request_id, int $actor_id, callable $refund): void
    {
        $payment = $this->payments->find_by_id($payment_id);
        $booking = null !== $payment && $payment->property_id === $property_id ? $this->bookings->find_by_id($payment->booking_id) : null;
        if (null === $payment || null === $booking || $booking->property_id !== $property_id) {
            throw new PaymentException('Payment not found.', 'ameliastay_payment_not_found', 404);
        }
        $before = $this->summaries->for_booking($booking);
        $reopened = self::reopened_by($before, $payment->refundable_balance());
        $this->assert_refund_settles($booking, $reopened, $reason);
        $response = $refund();
        try {
            $this->transactional(function () use ($payment, $booking, $before, $reopened, $reason, $request_id, $actor_id, $response): void {
                // Decided under the booking lock reconciliation takes: the refund status read
                // here is either final, or reconciliation runs later and finds the parked entry.
                $this->locked_booking($payment->property_id, (int) $booking->id);
                $row = $this->refund_row($payment, (string) ($response['refund_id'] ?? ''));
                $request = new RefundAdjustmentRequest($payment->property_id, (int) $booking->id, $reopened, $reason, $request_id, $actor_id, (int) $payment->id, ($nullsafeVariable1 = $row) ? $nullsafeVariable1->id : null);
                if (!$this->pending->hold_unless_completed($booking, $row, $request, $before->balance_due_cents)) {
                    $this->settle_refund($request, $before);
                }
            });
        } catch (\Throwable $exception) {
            $this->logger->error('Balance adjustment after a gateway refund was not recorded.', array('exception' => $exception, 'payment_id' => $payment_id, 'request_id' => $request_id));
            throw new PaymentException('The refund was issued, but the balance adjustment was not recorded. Adjust the balance by hand.', 'ameliastay_balance_adjustment_after_refund', 409, array('cause' => $exception instanceof PaymentException ? \esc_html($exception->get_error_code()) : 'ameliastay_balance_adjustment_failed'));
        }
    }
    /**
     * Take the booking lock a gateway refund's adjustment is decided under.
     *
     * Reconciliation takes it before recording a refund outcome, so a refund request
     * still deciding whether to park its adjustment either finishes first, and
     * reconciliation finds the parked entry, or waits and reads the final status.
     *
     * @param Payment $refund Refund whose outcome is about to be recorded.
     */
    public function lock_for_refund(Payment $refund): void
    {
        $this->bookings->find_by_id_for_update($refund->property_id, $refund->booking_id);
    }
    /**
     * Record, or drop, the adjustment that waited for a gateway refund's outcome.
     *
     * Called by refund reconciliation inside its transaction. A completed refund gets
     * its adjustment recorded against the balance it reopened, never more than is due
     * by then; a failed refund, or a balance settled meanwhile, leaves a timeline entry
     * saying the adjustment was dropped. Nothing happens for refunds without one.
     *
     * @param Payment $refund    Refund row the gateway just completed or failed.
     * @param bool    $succeeded Whether the refund completed.
     *
     * @throws PaymentException When the booking is missing or the submission id was reused.
     */
    public function finish_refund_adjustment(Payment $refund, bool $succeeded): void
    {
        $pending = $this->pending->find($refund);
        if (null === $pending) {
            return;
        }
        if (!$succeeded) {
            $this->pending->drop($refund, $pending, 'refund_failed');
            return;
        }
        $this->transactional(function () use ($refund, $pending): ?BookingObligation {
            $booking = $this->locked_booking($refund->property_id, $refund->booking_id);
            $summary = $this->summaries->for_booking($booking);
            $amount = \min($pending->amount_cents, $summary->balance_due_cents);
            if ($amount <= 0) {
                $this->pending->drop($refund, $pending, 'no_balance_due');
                return null;
            }
            $existing = $this->replay($pending->request_id, $refund->booking_id, $amount);
            if (null !== $existing) {
                return $existing;
            }
            return $this->record($booking, $summary->balance_due_cents, $amount, $pending->reason, $pending->request_id, $pending->actor_id, $refund->id, $pending->payment_id);
        });
    }
    /**
     * Balance a refund of the given amount would reopen.
     *
     * @param CalendarBookingPaymentSummary $before       Current payment summary.
     * @param int                           $refund_cents Refund amount.
     */
    public static function reopened_by(CalendarBookingPaymentSummary $before, int $refund_cents): int
    {
        $obligation = $before->net_collected_cents + $before->balance_due_cents - $before->refund_due_cents;
        $after = \max(0, $obligation - ($before->net_collected_cents - $refund_cents));
        return \max(0, $after - $before->balance_due_cents);
    }
    /**
     * Check, before a refund is written, that it can be settled with an adjustment.
     *
     * @param Booking                       $booking      Booking being refunded.
     * @param CalendarBookingPaymentSummary $before       Current payment summary.
     * @param int                           $refund_cents Amount about to be refunded.
     * @param string                        $reason       Reason staff gave.
     *
     * @throws PaymentException When the stay is not finished, the reason is empty or the refund reopens nothing.
     */
    public function assert_refund_can_settle(Booking $booking, CalendarBookingPaymentSummary $before, int $refund_cents, string $reason): void
    {
        $this->assert_refund_settles($booking, self::reopened_by($before, $refund_cents), $reason);
    }
    /**
     * Run work in a transaction that nests inside any open one.
     *
     * @template T
     * @param callable(): T $work Work under the booking lock.
     * @return T
     *
     * @throws \Throwable The failure of the work, after rollback.
     */
    private function transactional(callable $work)
    {
        $this->transactions->begin();
        try {
            $result = $work();
            $this->transactions->commit();
            return $result;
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
     * Lock the booking inside the property; another property's booking does not exist.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws PaymentException When the booking is not in the property.
     */
    private function locked_booking(int $property_id, int $booking_id): Booking
    {
        $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
        if (null === $booking || $booking->property_id !== $property_id) {
            throw new PaymentException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        return $booking;
    }
    /**
     * The adjustment a repeated submission already recorded, which must describe the same change.
     *
     * @param string $request_id Submission identifier.
     * @param int    $booking_id Booking addressed now.
     * @param int    $amount     Amount submitted now.
     *
     * @throws PaymentException When the submission id was reused for something else.
     */
    private function replay(string $request_id, int $booking_id, int $amount): ?BookingObligation
    {
        $existing = $this->obligations->find_by_idempotency_key(BookingObligation::ADJUSTMENT_KEY_PREFIX . $request_id);
        if (null !== $existing && ($existing->booking_id !== $booking_id || $existing->amount->amount_cents() !== $amount)) {
            throw new PaymentException('This submission has already recorded a different adjustment. Reopen the dialog.', 'ameliastay_balance_adjustment_reused', 409);
        }
        return $existing;
    }
    /**
     * Reject bookings that must be repriced instead, and amounts above the balance due.
     *
     * @param Booking                       $booking Locked booking.
     * @param CalendarBookingPaymentSummary $summary Current payment summary.
     * @param int                           $amount  Requested write-off.
     *
     * @throws PaymentException When the adjustment is not allowed.
     */
    private function assert_adjustable(Booking $booking, CalendarBookingPaymentSummary $summary, int $amount): void
    {
        $reason = $this->policy->unavailable_reason($booking, $summary);
        if (null !== $reason) {
            $message = \AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy::REASON_NO_BALANCE_DUE === $reason ? 'This booking has no balance due to adjust.' : 'Only finished stays and cancelled or no-show bookings can have their balance adjusted. Edit the booking to change its price.';
            throw new PaymentException(\esc_html($message), 'ameliastay_balance_adjustment_not_allowed', 409, array('reason' => \esc_html($reason)));
        }
        if ($amount <= 0 || $amount > $summary->balance_due_cents) {
            throw new PaymentException('Amount must be greater than zero and no greater than the balance due.', 'ameliastay_balance_adjustment_amount', 409, array('balance_due_cents' => (int) $summary->balance_due_cents));
        }
    }
    /**
     * A refund settles only with a reason, on a finished stay, and when it reopens a balance.
     *
     * @param Booking $booking  Booking being refunded.
     * @param int     $reopened Balance the refund reopens.
     * @param string  $reason   Reason staff gave.
     *
     * @throws PaymentException When nothing can be settled.
     */
    private function assert_refund_settles(Booking $booking, int $reopened, string $reason): void
    {
        if ('' === \trim($reason)) {
            throw new PaymentException('Enter a reason for adjusting the balance.', 'ameliastay_balance_adjustment_invalid', 422, array('field' => 'adjustment_reason'));
        }
        if (!$this->policy->stay_finished($booking)) {
            throw new PaymentException('Only a refund on a finished stay can adjust the balance at the same time.', 'ameliastay_balance_adjustment_not_applicable', 409, array('reason' => 'booking_status'));
        }
        if ($reopened <= 0) {
            throw new PaymentException('This refund does not reopen a balance, so there is nothing to adjust.', 'ameliastay_balance_adjustment_not_applicable', 409, array('reason' => 'no_balance_due'));
        }
    }
    /**
     * The refund row a gateway just made, by its gateway refund id.
     *
     * @param Payment $payment           Refunded payment.
     * @param string  $gateway_refund_id Gateway refund reference; empty when unknown.
     */
    private function refund_row(Payment $payment, string $gateway_refund_id): ?Payment
    {
        if ('' === $gateway_refund_id) {
            return null;
        }
        foreach ($this->payments->find_all_by_booking_id($payment->property_id, $payment->booking_id) as $record) {
            if (PaymentKind::Refund() === $record->kind && $record->parent_payment_id === $payment->id && (string) $record->gateway_refund_id === $gateway_refund_id) {
                return $record;
            }
        }
        return null;
    }
    /**
     * Store the adjustment and its timeline entry.
     *
     * @param Booking  $booking           Locked booking.
     * @param int      $balance_before    Balance due before the adjustment.
     * @param int      $amount            Write-off amount.
     * @param string   $reason            Reason staff gave.
     * @param string   $request_id        Submission identifier.
     * @param int      $actor_id          Staff user id.
     * @param int|null $refund_payment_id Refund the adjustment came with.
     * @param int|null $payment_id        Payment staff started from.
     */
    private function record(Booking $booking, int $balance_before, int $amount, string $reason, string $request_id, int $actor_id, ?int $refund_payment_id, ?int $payment_id): BookingObligation
    {
        $currency = $booking->financials->get_currency();
        $actor = $actor_id > 0 ? $actor_id : null;
        $adjustment = $this->obligations->add(BookingObligation::adjustment($booking->property_id, (int) $booking->id, $currency, Money::from_minor_units($amount, new CurrencyCode($currency)), $reason, $request_id, $actor, $refund_payment_id, $payment_id));
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, AuditEvent::BOOKING_BALANCE_ADJUSTED, ActorType::admin(), $actor, array('obligation_id' => $adjustment->id, 'amount_cents' => $amount, 'currency' => $adjustment->amount->currency()->value(), 'reason' => $adjustment->reason(), 'balance_due_after_cents' => \max(0, $balance_before - $amount), 'refund_payment_id' => $refund_payment_id, 'payment_id' => $payment_id)));
        return $adjustment;
    }
}
