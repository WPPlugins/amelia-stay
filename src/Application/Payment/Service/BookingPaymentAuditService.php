<?php

/**
 * Booking payment audit writer.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\CapturedPayment;
/**
 * Keeps payment events consistent across gateway success and refund workflows.
 */
final class BookingPaymentAuditService
{
    /**
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * Constructor.
     *
     * @param BookingAuditLogRepositoryInterface $audit_logs Booking audit storage.
     */
    public function __construct(BookingAuditLogRepositoryInterface $audit_logs)
    {
        $this->audit_logs = $audit_logs;
    }
    /**
     * Append a payment outcome to its booking timeline.
     *
     * @param Payment $payment Payment entity.
     * @param string  $event   Audit event code.
     */
    public function append_payment_outcome(Payment $payment, string $event): void
    {
        $this->audit_logs->append(new BookingAuditLog($payment->booking_id, $payment->property_id, $event, ActorType::system(), null, array('payment_id' => $payment->id, 'amount_cents' => $payment->amount_cents, 'currency' => $payment->currency, 'gateway' => $payment->gateway)));
    }
    /**
     * Preserve the expected amount and gateway evidence for staff reconciliation.
     *
     * @param Payment         $expected Original payment row.
     * @param CapturedPayment $captured Gateway evidence.
     */
    public function append_amount_mismatch(Payment $expected, CapturedPayment $captured): void
    {
        $this->audit_logs->append(new BookingAuditLog($expected->booking_id, $expected->property_id, AuditEvent::PAYMENT_AMOUNT_MISMATCH, ActorType::system(), null, array('expected' => $expected->amount_cents, 'expected_currency' => $expected->currency, 'captured' => $captured->amount_cents, 'currency' => $captured->currency)));
    }
    /**
     * Append confirmation caused by a successful payment.
     *
     * @param Booking $booking Confirmed booking.
     * @param Payment $payment Successful payment.
     */
    public function append_booking_confirmed(Booking $booking, Payment $payment): void
    {
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, AuditEvent::BOOKING_CONFIRMED, ActorType::system(), null, array('payment_id' => $payment->id, 'gateway' => $payment->gateway)));
    }
    /**
     * Record a refund after its refund row is persisted: requested while pending, refunded once completed.
     *
     * @param Payment $payment Refunded payment, with the new refund counted.
     * @param Payment $refund  Persisted refund record.
     */
    public function append_refund(Payment $payment, Payment $refund): void
    {
        if ($refund->amount_cents <= 0) {
            return;
        }
        switch (\true) {
            case PaymentStatus::Pending() === $refund->status:
                $event = AuditEvent::PAYMENT_REFUND_REQUESTED;
                break;
            case PaymentStatus::Failed() === $refund->status:
                $event = AuditEvent::PAYMENT_REFUND_FAILED;
                break;
            case PaymentStatus::Refunded() === $payment->effective_status():
                $event = AuditEvent::PAYMENT_REFUNDED;
                break;
            default:
                $event = AuditEvent::PAYMENT_PARTIALLY_REFUNDED;
                break;
        }
        $this->audit_logs->append(new BookingAuditLog($payment->booking_id, $payment->property_id, $event, null !== $refund->recorded_by ? ActorType::admin() : ActorType::system(), $refund->recorded_by, array('payment_id' => $payment->id, 'refund_payment_id' => $refund->id, 'refund_id' => (string) $refund->gateway_refund_id, 'refunded_amount_cents' => $refund->amount_cents, 'retained_amount_cents' => $payment->settlement->retained_amount_cents, 'currency' => $payment->currency, 'gateway' => $payment->gateway, 'method' => $refund->method->value, 'reference' => $refund->entry->reference)));
    }
}
