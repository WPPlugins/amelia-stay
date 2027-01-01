<?php

/**
 * Extras already recorded on bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Extras\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Application\Booking\DTO\BookingInitiationRequest;
use AmeliaStay\Application\Booking\Service\RetainedStayPricingService;
use AmeliaStay\Application\Extras\DTO\StayExtrasQuote;
use AmeliaStay\Application\Extras\Port\StayExtrasInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\StayDetails;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface;
use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines;
/** Keeps bookings with recorded extras correct: they keep their lines and amounts, whatever is edited. */
final class StoredStayExtras implements StayExtrasInterface
{
    /**
     * @var BookingExtraRepositoryInterface
     * @readonly
     */
    private BookingExtraRepositoryInterface $repository;
    /**
     * Constructor.
     *
     * @param BookingExtraRepositoryInterface $repository Recorded lines.
     */
    public function __construct(BookingExtraRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }
    /**
     * A new stay has no extra lines.
     *
     * @param BookingInitiationRequest|BookingRequest $request  Checkout.
     * @param string                                  $currency Property currency.
     */
    public function quote($request, string $currency): ?StayExtrasQuote
    {
        unset($request, $currency);
        return null;
    }
    /**
     * {@inheritDoc}
     *
     * @param Booking $booking Booking.
     */
    public function stored(Booking $booking): BookingExtraLines
    {
        return $this->repository->find_by_booking($booking->property_id, (int) $booking->id, \true);
    }
    /**
     * The recorded lines, once they agree with the total the booking stores.
     *
     * @param Booking     $booking Booking.
     * @param StayDetails $stay    Edited stay; the lines do not depend on it.
     * @throws BookingException When the recorded amounts disagree.
     */
    public function for_stay(Booking $booking, StayDetails $stay): BookingExtraLines
    {
        unset($stay);
        $lines = $this->repository->find_by_booking($booking->property_id, (int) $booking->id);
        if ($lines->total_cents() !== $booking->financials->get_extras_amount_cents()) {
            $error = RetainedStayPricingService::unrecoverable('extras');
            throw $error;
        }
        return $lines;
    }
    /**
     * Nothing to write: the recorded lines never change.
     *
     * @param Booking           $booking Booking.
     * @param BookingExtraLines $lines   Lines.
     */
    public function persist(Booking $booking, BookingExtraLines $lines): void
    {
        unset($booking, $lines);
    }
}
