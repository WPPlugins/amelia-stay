<?php

/**
 * Guest payment state resolved from the shared monetary summary.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\CalendarBookingPaymentSummary;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\GuestPaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\GatewayPaymentProgress;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Service\PendingBankTransfer;
/** The first matching rule wins; each gateway decides when its unfinished payment is still processing. */
final class GuestPaymentStatusResolver
{
    /**
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    /**
     * Constructor.
     *
     * @param PaymentGatewayRegistry $gateways Registered online gateways.
     */
    public function __construct(PaymentGatewayRegistry $gateways)
    {
        $this->gateways = $gateways;
    }
    /**
     * Resolve the guest status and method of the payment due at booking.
     *
     * @param Booking                       $booking Booking status and deposit policy.
     * @param CalendarBookingPaymentSummary $summary Shared amounts.
     * @param Payment[]                     $payments Booking payment rows.
     * @param GatewayPaymentProgress|null   $progress Progress of the newest online payment.
     * @return array{0:GuestPaymentStatus,1:?string}
     */
    public function resolve(Booking $booking, CalendarBookingPaymentSummary $summary, array $payments, ?GatewayPaymentProgress $progress): array
    {
        $online = $this->newest_online($payments);
        $method = ($nullsafeVariable1 = $online) ? $nullsafeVariable1->gateway : null;
        if (0 === $summary->deposit_due_cents && $summary->paid_amount_cents > 0) {
            return array(GuestPaymentStatus::Paid(), $this->paid_method($payments));
        }
        if (null !== PendingBankTransfer::among($payments)) {
            return array(GuestPaymentStatus::PendingBankTransfer(), 'bank_transfer');
        }
        if ('pending' === $booking->status->value()) {
            return array($this->pending_status($online, $progress), $method);
        }
        if (null !== $online && in_array($online->status, array(PaymentStatus::Pending(), PaymentStatus::Failed(), PaymentStatus::Voided()), \true)) {
            return array(GuestPaymentStatus::Failed(), $method);
        }
        return array(0 === $booking->financials->get_deposit_amount_cents() ? GuestPaymentStatus::NoPaymentNeeded() : GuestPaymentStatus::DueAtProperty(), $method);
    }
    /**
     * A pending booking processes only an online charge that may really be in flight.
     *
     * @param Payment|null                $online Newest online row.
     * @param GatewayPaymentProgress|null $progress Gateway progress.
     */
    private function pending_status(?Payment $online, ?GatewayPaymentProgress $progress): GuestPaymentStatus
    {
        if (null === $online) {
            return GuestPaymentStatus::Failed();
        }
        $processing = (($nullsafeVariable2 = $this->gateways->get($online->gateway)) ? $nullsafeVariable2->is_processing($online, $progress) : null) ?? \false;
        return $processing ? GuestPaymentStatus::Processing() : GuestPaymentStatus::Failed();
    }
    /**
     * Identify the newest collected payment, ignoring later unsuccessful attempts.
     *
     * @param Payment[] $payments Booking payment rows.
     */
    private function paid_method(array $payments): ?string
    {
        $newest = null;
        foreach ($payments as $payment) {
            if (PaymentStatus::Succeeded() === $payment->status && (null === $newest || $payment->id > $newest->id)) {
                $newest = $payment;
            }
        }
        if (null === $newest) {
            return null;
        }
        if (PaymentMethod::BankTransfer() === $newest->method) {
            return 'bank_transfer';
        }
        return null !== $this->gateways->get($newest->gateway) ? $newest->gateway : null;
    }
    /**
     * Highest identity among the online gateway rows.
     *
     * @param Payment[] $payments Booking payments.
     */
    private function newest_online(array $payments): ?Payment
    {
        $newest = null;
        foreach ($payments as $payment) {
            if (null !== $this->gateways->get($payment->gateway) && (null === $newest || $payment->id > $newest->id)) {
                $newest = $payment;
            }
        }
        return $newest;
    }
}
