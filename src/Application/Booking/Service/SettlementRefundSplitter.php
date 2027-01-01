<?php

/**
 * Splits a settlement refund into the gateway part and the manual part.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\SettlementRefundSplit;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Finance\ValueObject\RefundResult;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\RetentionAllocator;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * Uses the payments and the newest-first retention the cancellation / no-show refund hook uses, so the
 * preview and the commit show the same automatic amount. Whatever the gateways do not return is manual.
 */
class SettlementRefundSplitter
{
    /**
     * @var PaymentRepositoryInterface
     * @readonly
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var PaymentGatewayRegistry|null
     * @readonly
     */
    private ?PaymentGatewayRegistry $gateways = null;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface  $payments Payment ledger.
     * @param PaymentGatewayRegistry|null $gateways Registered gateways; null preserves previous-minor constructor callers.
     */
    public function __construct(PaymentRepositoryInterface $payments, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->payments = $payments;
        $this->gateways = $gateways;
    }
    /**
     * Split the refund of a settlement.
     *
     * @param Booking      $booking Booking being settled.
     * @param RefundResult $result  Settlement amounts.
     */
    public function split(Booking $booking, RefundResult $result): SettlementRefundSplit
    {
        $refund = $result->refund_amount()->amount_cents();
        if ($refund <= 0) {
            return new SettlementRefundSplit(0, 0);
        }
        $gateway = \array_values(\array_filter($this->payments->find_refundable_by_booking_id($booking->property_id, (int) $booking->id), fn(Payment $payment): bool => $this->is_registered($payment)));
        $balances = \array_map(static fn(Payment $payment): int => $payment->refundable_balance(), $gateway);
        $kept = RetentionAllocator::retained_per_payment($balances, $result->retained_amount()->amount_cents());
        $automatic = 0;
        $automatic_methods = array();
        foreach ($gateway as $index => $payment) {
            $refunded = $balances[$index] - $kept[$index];
            if ($refunded > 0) {
                $automatic += $refunded;
                $automatic_methods[] = $payment->method->value;
            }
        }
        return SettlementRefundSplit::of($refund, $automatic, self::unique($automatic_methods), $this->manual_methods($booking));
    }
    /**
     * Manual payment methods that still hold money for the booking.
     *
     * @param Booking $booking Booking.
     *
     * @return list<string>
     */
    private function manual_methods(Booking $booking): array
    {
        $methods = array();
        foreach ($this->payments->find_all_by_booking_id($booking->property_id, (int) $booking->id) as $payment) {
            if ($this->requires_manual_refund($payment) && $payment->refundable_balance() > 0) {
                $methods[] = $payment->method->value;
            }
        }
        return self::unique($methods);
    }
    /**
     * Removed gateways leave completed money for staff, including historical partial refunds.
     *
     * @param Payment $payment Persisted ledger row.
     */
    private function requires_manual_refund(Payment $payment): bool
    {
        return PaymentStatus::Succeeded() === $payment->status && $payment->method->is_manual() || !$payment->method->is_manual() && !$this->is_registered($payment) && \in_array($payment->status, array(PaymentStatus::Succeeded(), PaymentStatus::PartiallyRefunded()), \true);
    }
    /**
     * Only registration absence changes automatic allocation; registered gateway policy stays unchanged.
     *
     * @param Payment $payment Persisted ledger row.
     */
    private function is_registered(Payment $payment): bool
    {
        return null === $this->gateways || $this->gateways->has($payment->gateway);
    }
    /**
     * Distinct values in first-seen order.
     *
     * @param string[] $values Values.
     *
     * @return list<string>
     */
    private static function unique(array $values): array
    {
        return \array_values(\array_unique($values));
    }
}
