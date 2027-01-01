<?php

/**
 * Outcome of admin cancellation.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\Entity\BookingObligation;
/**
 * Persisted booking plus its settlement (penalty, refund, amount due).
 */
final class CancellationResult
{
    /**
     * @var Booking
     */
    public Booking $booking;
    /**
     * @var BookingSettlement
     */
    public \AmeliaStay\Application\Booking\DTO\BookingSettlement $settlement;
    /**
     * @var BookingObligation|null
     */
    public ?BookingObligation $fee = null;
    /**
     * Constructor.
     *
     * @param Booking                $booking    Persisted booking.
     * @param BookingSettlement      $settlement Settlement and audit reason.
     * @param BookingObligation|null $fee        Fee recorded for the penalty; null when nothing is owed.
     */
    public function __construct(Booking $booking, \AmeliaStay\Application\Booking\DTO\BookingSettlement $settlement, ?BookingObligation $fee = null)
    {
        $this->booking = $booking;
        $this->settlement = $settlement;
        $this->fee = $fee;
    }
}
