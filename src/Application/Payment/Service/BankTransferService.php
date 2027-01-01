<?php

/**
 * Bank transfer lifecycle: expected, then received or canceled.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Application\Payment\DTO\MarkReceivedRequest;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\PendingBankTransfer;
use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\PaymentType;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
/**
 * A bank transfer starts as a pending payment for the amount the guest owes.
 * It counts as pending, never as collected, until staff mark it received.
 * Canceling a transfer the guest never sent is a void (see VoidPaymentService).
 */
final class BankTransferService
{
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
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var CalendarBookingPaymentSummaryService
     * @readonly
     */
    private CalendarBookingPaymentSummaryService $balances;
    /**
     * @var BankTransferTerms
     * @readonly
     */
    private \AmeliaStay\Application\Payment\Service\BankTransferTerms $terms;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface           $payments     Payment ledger.
     * @param BookingAuditLogRepositoryInterface   $audit_logs   Audit storage.
     * @param TransactionManagerInterface          $transactions Database transaction boundary.
     * @param BookingRepositoryInterface           $bookings     Bookings.
     * @param CalendarBookingPaymentSummaryService $balances   Booking balance rules.
     * @param BankTransferTerms                    $terms        Property bank details and deadline rule.
     */
    public function __construct(PaymentRepositoryInterface $payments, BookingAuditLogRepositoryInterface $audit_logs, TransactionManagerInterface $transactions, BookingRepositoryInterface $bookings, CalendarBookingPaymentSummaryService $balances, \AmeliaStay\Application\Payment\Service\BankTransferTerms $terms)
    {
        $this->payments = $payments;
        $this->audit_logs = $audit_logs;
        $this->transactions = $transactions;
        $this->bookings = $bookings;
        $this->balances = $balances;
        $this->terms = $terms;
    }
    /**
     * Open the expected transfer when staff chose bank transfer for a new booking.
     *
     * Runs inside the caller's transaction. Unpaid opens nothing.
     *
     * @param Booking     $booking        Persisted booking.
     * @param string|null $payment_method Payment choice from the admin booking form.
     * @param int         $actor_id       Admin who created the booking.
     */
    public function open_for_choice(Booking $booking, ?string $payment_method, int $actor_id): ?Payment
    {
        return PaymentMethod::BankTransfer()->value === $payment_method ? $this->open($booking, $actor_id) : null;
    }
    /**
     * Record the transfer expected for a booking, for what the guest still owes.
     *
     * A booking that already expects a transfer keeps that record; nothing is written.
     *
     * @param Booking $booking  Persisted booking.
     * @param int     $actor_id Admin who chose bank transfer.
     * @return Payment|null Null when nothing is owed.
     */
    public function open(Booking $booking, int $actor_id): ?Payment
    {
        $existing = $this->pending_transfer($booking);
        if (null !== $existing) {
            return $existing;
        }
        return $this->expect($booking, $this->balances->for_booking($booking)->balance_due_cents, PaymentType::PayAtProperty(), $actor_id);
    }
    /**
     * Record the transfer of a guest who chose bank transfer in the public checkout (AMST-160).
     *
     * The amount is what the booking policy asks for at booking. Runs inside the
     * caller's transaction; a booking that already expects a transfer keeps that record.
     *
     * @param Booking $booking Persisted, confirmed booking.
     * @return Payment|null Null when the policy asks for nothing at booking.
     */
    public function open_for_guest(Booking $booking): ?Payment
    {
        $existing = $this->pending_transfer($booking);
        if (null !== $existing) {
            return $existing;
        }
        $amount = $booking->financials->get_deposit_amount_cents();
        return $this->expect($booking, $amount, PaymentType::for_amounts($amount, $booking->financials->get_total_amount_cents()), null);
    }
    /**
     * Write the pending transfer and its timeline entry.
     *
     * @param Booking     $booking      Persisted booking.
     * @param int         $amount_cents Expected amount.
     * @param PaymentType $type         Ledger type.
     * @param int|null    $actor_id     Admin who chose bank transfer; null when the guest did.
     * @return Payment|null Null when the amount is not positive.
     */
    private function expect(Booking $booking, int $amount_cents, PaymentType $type, ?int $actor_id): ?Payment
    {
        if ($amount_cents <= 0) {
            return null;
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $payment = new Payment((int) $booking->id, null, null, PaymentStatus::Pending(), $type, $amount_cents, \strtolower($booking->financials->get_currency()), $now, $now);
        $payment->property_id = $booking->property_id;
        $payment->gateway = PaymentMethod::BankTransfer()->value;
        $payment->method = PaymentMethod::BankTransfer();
        $payment->recorded_by = $actor_id;
        $payment->entry = new ManualEntry(null, null, null, $this->terms->due_date($booking));
        $this->payments->save($payment);
        $this->append($payment, AuditEvent::PAYMENT_TRANSFER_EXPECTED, $actor_id, '');
        return $payment;
    }
    /**
     * Transfer the booking already expects, if any.
     *
     * @param Booking $booking Persisted booking.
     */
    private function pending_transfer(Booking $booking): ?Payment
    {
        return PendingBankTransfer::among($this->payments->find_all_by_booking_id($booking->property_id, (int) $booking->id));
    }
    /**
     * Confirm the transfer arrived; repeating the same confirmation returns the record.
     *
     * The received amount may differ from the expected one while the transfer is
     * pending, but never exceeds what the booking still owes.
     *
     * @param MarkReceivedRequest $request Validated admin input.
     * @return Payment Completed payment.
     * @throws PaymentException When the payment is missing, outside the property or not a pending transfer.
     * @throws \Throwable Persistence failures, after rollback.
     */
    public function mark_received(MarkReceivedRequest $request): Payment
    {
        $initial = $this->payments->find_by_id($request->payment_id);
        $this->transactions->begin();
        try {
            $payment = $this->locked_payment($request, $initial);
            if ((($nullsafeVariable1 = $payment) ? $nullsafeVariable1->property_id : null) !== $request->property_id) {
                throw new PaymentException('Payment not found.', 'ameliastay_payment_not_found', 404);
            }
            if (PaymentStatus::Succeeded() === $payment->status && PaymentMethod::BankTransfer() === $payment->method && null !== $payment->entry->received_at) {
                $this->transactions->commit();
                return $payment;
            }
            $amount = $request->amount_cents ?? $payment->amount_cents;
            $this->assert_within_balance($payment, $amount);
            if ($amount !== $payment->amount_cents) {
                $payment = $payment->with_expected_amount($amount);
            }
            $payment->mark_received($request->received_at, $request->reference, $request->note, $request->actor_id);
            $this->payments->save($payment);
            $this->append($payment, AuditEvent::PAYMENT_SUCCEEDED, $request->actor_id, $request->reference);
            $this->transactions->commit();
            return $payment;
        } catch (\Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
    }
    /**
     * Serialize confirmations with manual recording on the same booking.
     *
     * @param MarkReceivedRequest $request Staff confirmation.
     * @param Payment|null        $payment Payment read before starting the transaction.
     * @throws PaymentException When the booking or payment is outside the property.
     */
    private function locked_payment(MarkReceivedRequest $request, ?Payment $payment): ?Payment
    {
        if ((($nullsafeVariable2 = $payment) ? $nullsafeVariable2->property_id : null) !== $request->property_id) {
            return null;
        }
        $booking = $this->bookings->find_by_id_for_update($request->property_id, $payment->booking_id);
        if (null === $booking) {
            throw new PaymentException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        return $this->payments->find_by_id($request->payment_id);
    }
    /**
     * Reject a received amount above the booking's balance due.
     *
     * @param Payment $payment Pending transfer (not counted in the balance).
     * @param int     $amount  Received amount.
     *
     * @throws PaymentException When the amount is too high.
     */
    private function assert_within_balance(Payment $payment, int $amount): void
    {
        $booking = $this->bookings->find_by_id($payment->booking_id);
        $balance = null !== $booking ? $this->balances->for_booking($booking)->balance_due_cents : 0;
        if ($amount > $balance) {
            throw new PaymentException(\esc_html__('The received amount is higher than the balance due. Record the difference separately or cancel the transfer.', 'amelia-stay'), 'ameliastay_payment_amount_exceeds_balance', 409);
        }
    }
    /**
     * Append a bank transfer event to the booking timeline.
     *
     * @param Payment  $payment   Bank transfer record.
     * @param string   $event     Audit event.
     * @param int|null $actor_id  Admin user; null when the guest acted.
     * @param string   $reference Bank reference.
     */
    private function append(Payment $payment, string $event, ?int $actor_id, string $reference): void
    {
        $this->audit_logs->append(new BookingAuditLog($payment->booking_id, $payment->property_id, $event, null !== $actor_id ? ActorType::admin() : ActorType::guest(), $actor_id, array('payment_id' => $payment->id, 'amount_cents' => $payment->amount_cents, 'currency' => $payment->currency, 'method' => $payment->method->value, 'reference' => $reference)));
    }
}
