<?php

/**
 * Extras port of the booking pricing paths.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Extras\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Application\Booking\DTO\BookingInitiationRequest;
use AmeliaStay\Application\Extras\DTO\StayExtrasQuote;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\StayDetails;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines;
/** Extras of a new checkout and of an existing booking. */
interface StayExtrasInterface
{
    /**
     * Extras of a quote or a confirm; null when the request asks for none, as a search does.
     *
     * @param BookingInitiationRequest|BookingRequest $request  Checkout.
     * @param string                                  $currency Property currency.
     * @throws BookingException When the checkout cannot be priced with them.
     */
    public function quote($request, string $currency): ?StayExtrasQuote;
    /**
     * Recorded lines for display; a damaged snapshot is shown as stored.
     *
     * @param Booking $booking Booking.
     */
    public function stored(Booking $booking): BookingExtraLines;
    /**
     * Lines an edited booking has for its new stay.
     *
     * @param Booking     $booking Booking.
     * @param StayDetails $stay    Edited stay.
     * @throws BookingException When the recorded lines disagree with the booking total.
     */
    public function for_stay(Booking $booking, StayDetails $stay): BookingExtraLines;
    /**
     * Write the lines of a saved booking inside the caller's transaction.
     *
     * @param Booking           $booking Booking.
     * @param BookingExtraLines $lines   Lines from {@see self::quote()} or {@see self::for_stay()}.
     */
    public function persist(Booking $booking, BookingExtraLines $lines): void;
}
