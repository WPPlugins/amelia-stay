<?php

/**
 * Pending payment check of the gateway that owns the newest online row.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Port\PendingPaymentCheckInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\GatewayPaymentProgress;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Answers for the newest online payment row of the booking, not "first non-null" (AMST-400, R15).
 *
 * GuestPaymentStatusResolver reads the progress against the newest online row of any gateway, so
 * a guest who tried one gateway and then another must get the answer of the second. The check is
 * picked by that row's gateway; a gateway without a check, such as Square, answers null.
 */
final class CompositePendingPaymentCheck implements PendingPaymentCheckInterface
{
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var PaymentGatewayRegistry
     */
    private \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface $payments Booking payment rows.
     * @param PaymentGatewayRegistry     $gateways Registered gateways and their pending checks.
     * @param LoggerInterface            $logger   Diagnostic warnings without secrets.
     */
    public function __construct(PaymentRepositoryInterface $payments, \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways, LoggerInterface $logger)
    {
        $this->payments = $payments;
        $this->gateways = $gateways;
        $this->logger = $logger;
    }
    /**
     * The answer of the check of the newest online row's gateway; null when there is no online row
     * or no check for its gateway. Never throws.
     *
     * @param Booking $booking Pending booking.
     */
    public function check_pending(Booking $booking): ?GatewayPaymentProgress
    {
        try {
            $newest = $this->newest_online($booking);
            $check = null === $newest ? null : (($nullsafeVariable1 = $this->gateways->get($newest->gateway)) ? $nullsafeVariable1->pending_check() : null);
            return null === $check ? null : $check->check_pending($booking);
        } catch (\Throwable $exception) {
            $this->logger->warning('Pending booking payment could not be checked.', array('booking_id' => $booking->id));
            return GatewayPaymentProgress::Unknown();
        }
    }
    /**
     * Highest identity among the online gateway rows.
     *
     * @param Booking $booking Pending booking.
     */
    private function newest_online(Booking $booking): ?Payment
    {
        $newest = null;
        foreach ($this->payments->find_all_by_booking_id($booking->property_id, (int) $booking->id) as $payment) {
            if (null !== $this->gateways->get($payment->gateway) && (null === $newest || $payment->id > $newest->id)) {
                $newest = $payment;
            }
        }
        return $newest;
    }
}
