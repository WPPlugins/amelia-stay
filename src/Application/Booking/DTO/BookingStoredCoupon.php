<?php

/**
 * Coupon a booking was redeemed with, as a pricing input of an admin edit.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\CouponQuoteInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
/**
 * The coupon of a booking whose stay is priced again (AMST-432).
 * {@see CouponQuoteInterface::resolve_booked()} decides whether the booking keeps it.
 */
final class BookingStoredCoupon implements \AmeliaStay\Application\Booking\DTO\BookingCouponInput
{
    /**
     * @var Booking
     * @readonly
     */
    private Booking $booking;
    /**
     * Constructor.
     *
     * @param Booking $booking Booking being repriced.
     */
    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
    }
    /**
     * {@inheritDoc}
     *
     * @param CouponQuoteInterface $service  Coupon resolver.
     * @param int                  $subtotal Post-LOS subtotal.
     * @param int                  $nights   Stay length; not used, minimum nights are not checked again.
     * @param int                  $step     Smallest unit of the currency in hundredths.
     */
    public function resolve(CouponQuoteInterface $service, int $subtotal, int $nights, int $step): \AmeliaStay\Application\Booking\DTO\BookingCouponResolution
    {
        unset($nights);
        return $service->resolve_booked($this->booking, $subtotal, $step);
    }
}
