<?php

/**
 * Outcome of marking a no-show.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\Entity\BookingObligation;
/**
 * Persisted booking plus the no-show settlement (frozen 0-day rule).
 */
final class NoShowResult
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
     * @param BookingSettlement      $settlement Penalty, refund, amount due and audit reason.
     * @param BookingObligation|null $fee        Fee recorded for the penalty; null when nothing is owed.
     */
    public function __construct(Booking $booking, \AmeliaStay\Application\Booking\DTO\BookingSettlement $settlement, ?BookingObligation $fee = null)
    {
        $this->booking = $booking;
        $this->settlement = $settlement;
        $this->fee = $fee;
    }
}
