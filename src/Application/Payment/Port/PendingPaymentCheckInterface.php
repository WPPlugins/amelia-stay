<?php

/**
 * Gateway check before assembling a pending confirmation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\ValueObject\GatewayPaymentProgress;
/** Implementations record captures, log failures and never throw. */
interface PendingPaymentCheckInterface
{
    /**
     * Ask the gateway and return the newest payment's progress, null when none was asked or captured.
     *
     * @param Booking $booking Pending booking.
     */
    public function check_pending(Booking $booking): ?GatewayPaymentProgress;
}
