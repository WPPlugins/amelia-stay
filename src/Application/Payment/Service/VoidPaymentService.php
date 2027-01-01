<?php

/**
 * Voiding manually recorded payments.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\VoidPaymentRequest;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
/** Keeps a mistaken manual payment on record while excluding it from totals. */
final class VoidPaymentService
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
     * Constructor.
     *
     * @param PaymentRepositoryInterface         $payments     Payment ledger.
     * @param BookingAuditLogRepositoryInterface $audit_logs   Audit storage.
     * @param TransactionManagerInterface        $transactions Database transaction boundary.
     * @param BookingRepositoryInterface         $bookings     Shared payment mutation lock.
     */
    public function __construct(PaymentRepositoryInterface $payments, BookingAuditLogRepositoryInterface $audit_logs, TransactionManagerInterface $transactions, BookingRepositoryInterface $bookings)
    {
        $this->payments = $payments;
        $this->audit_logs = $audit_logs;
        $this->transactions = $transactions;
        $this->bookings = $bookings;
    }
    /**
     * Void a payment; repeating the same void returns the voided record.
     *
     * @param VoidPaymentRequest $request Validated admin input.
     * @return Payment Voided payment.
     * @throws PaymentException When the payment is missing, outside the property or not voidable.
     * @throws \Throwable Persistence failures, after rollback.
     */
    public function void(VoidPaymentRequest $request): Payment
    {
        $initial = $this->payments->find_by_id($request->payment_id);
        $this->transactions->begin();
        try {
            $payment = $this->locked_payment($request, $initial);
            if ((($nullsafeVariable1 = $payment) ? $nullsafeVariable1->property_id : null) !== $request->property_id) {
                throw new PaymentException('Payment not found.', 'ameliastay_payment_not_found', 404);
            }
            if (PaymentStatus::Voided() === $payment->status && \trim($request->reason) === (($nullsafeVariable2 = $payment->void) ? $nullsafeVariable2->reason : null)) {
                $this->transactions->commit();
                return $payment;
            }
            $payment->void($request->actor_id, $request->reason, new DateTimeImmutable('now', new DateTimeZone('UTC')));
            $this->payments->save($payment);
            $this->audit_logs->append(new BookingAuditLog($payment->booking_id, $payment->property_id, AuditEvent::PAYMENT_VOIDED, ActorType::admin(), $request->actor_id, array('payment_id' => $payment->id, 'amount_cents' => $payment->amount_cents, 'currency' => $payment->currency, 'method' => $payment->method->value, 'reason' => ($nullsafeVariable3 = $payment->void) ? $nullsafeVariable3->reason : null)));
            $this->transactions->commit();
            return $payment;
        } catch (\Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
    }
    /**
     * Serialize voids with recording and receipt, then read the latest payment state.
     *
     * The initial lookup happens before begin() so it cannot establish an old
     * repeatable-read snapshot while another operation holds the booking lock.
     *
     * @param VoidPaymentRequest $request Staff request.
     * @param Payment|null       $initial Payment used only to locate the booking lock.
     * @throws PaymentException When the booking is missing or outside the property.
     */
    private function locked_payment(VoidPaymentRequest $request, ?Payment $initial): ?Payment
    {
        if ((($nullsafeVariable4 = $initial) ? $nullsafeVariable4->property_id : null) !== $request->property_id) {
            return null;
        }
        if (null === $this->bookings->find_by_id_for_update($request->property_id, $initial->booking_id)) {
            throw new PaymentException('Payment not found.', 'ameliastay_payment_not_found', 404);
        }
        return $this->payments->find_by_id($request->payment_id);
    }
}
