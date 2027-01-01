<?php

/**
 * Read-only preview of a cancellation or no-show settlement.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingSettlement;
use AmeliaStay\Application\Booking\DTO\SettlementAction;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\FinanceException;
/**
 * Runs the commit's own calculation ({@see BookingSettlementCalculator::for_action()}) without saving anything.
 */
class BookingSettlementPreviewService
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingSettlementCalculator
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\BookingSettlementCalculator $settlements;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface  $bookings    Bookings.
     * @param BookingSettlementCalculator $settlements Settlement math shared with the commit.
     */
    public function __construct(BookingRepositoryInterface $bookings, \AmeliaStay\Application\Booking\Service\BookingSettlementCalculator $settlements)
    {
        $this->bookings = $bookings;
        $this->settlements = $settlements;
    }
    /**
     * Settlement the action would record right now.
     *
     * @param int              $booking_id  Booking id.
     * @param int              $property_id Property scope.
     * @param SettlementAction $action      Cancel or no-show.
     * @param bool             $waive_fee   Explicit admin fee waiver.
     *
     * @throws BookingException With the commit's errors (not found, invalid transition, early no-show, missing snapshot).
     * @throws FinanceException When the settlement cannot be calculated.
     */
    public function preview(int $booking_id, int $property_id, SettlementAction $action, bool $waive_fee): BookingSettlement
    {
        return $this->settlements->for_action($this->booking($property_id, $booking_id), $action, $waive_fee);
    }
    /**
     * Booking in the property, or the commit's not-found error.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws BookingException When the booking does not exist in this property.
     */
    private function booking(int $property_id, int $booking_id): Booking
    {
        $booking = $this->bookings->find_by_id($booking_id);
        if (null !== $booking && $booking->property_id === $property_id) {
            return $booking;
        }
        $exception = new BookingException(\__('Booking not found.', 'amelia-stay'), 'ameliastay_booking_not_found', 404);
        throw $exception;
    }
}
