<?php

/**
 * Optional coupon quote port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingCouponResolution;
use AmeliaStay\Domain\Booking\Entity\Booking;
/** Shared coupon quote result for the booking pricing path. */
interface CouponQuoteInterface
{
    /**
     * Resolve an optional coupon against the accommodation subtotal.
     *
     * @param string|null $coupon_code Optional coupon code.
     * @param int         $subtotal_cents Original subtotal.
     * @param int         $nights Stay nights.
     * @param string      $guest_email Guest email.
     * @param int         $step Smallest unit of the currency in hundredths; the discount is a multiple of it.
     */
    public function resolve(?string $coupon_code, int $subtotal_cents, int $nights, string $guest_email, int $step = 1): BookingCouponResolution;
    /**
     * Resolve the coupon of a booking whose stay is priced again, with an explicit outcome.
     *
     * @param Booking $booking        Booking being repriced.
     * @param int     $subtotal_cents New subtotal after the stay discount.
     * @param int     $step           Smallest unit of the currency in hundredths.
     */
    public function resolve_booked(Booking $booking, int $subtotal_cents, int $step): BookingCouponResolution;
    /**
     * Store the coupon a new or changed booking was priced with, inside the transaction that saved
     * the booking. Not asked when the price takes the coupon off ({@see BookingCouponResolution::$clears_booked}).
     *
     * @param Booking                 $booking    Saved booking.
     * @param BookingCouponResolution $resolution Coupon result of its price.
     */
    public function save_booked(Booking $booking, BookingCouponResolution $resolution): void;
}
