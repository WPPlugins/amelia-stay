<?php

/**
 * Price of a stay without coupons.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingCouponResolution;
use AmeliaStay\Application\Booking\Port\CouponQuoteInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
/**
 * This plugin has no coupons: it cannot create, check or calculate one. An add-on that has them
 * binds its own class. A booking that add-on priced keeps its coupon, with its price, until it is
 * priced again.
 */
final class NoCouponQuote implements CouponQuoteInterface
{
    /**
     * The subtotal is the price.
     *
     * @param string|null $coupon_code Optional coupon code.
     * @param int         $subtotal_cents Original subtotal.
     * @param int         $nights Stay nights.
     * @param string      $guest_email Guest email.
     * @param int         $step Smallest unit of the currency in hundredths.
     */
    public function resolve(?string $coupon_code, int $subtotal_cents, int $nights, string $guest_email, int $step = 1): BookingCouponResolution
    {
        unset($coupon_code, $nights, $guest_email, $step);
        return new BookingCouponResolution($subtotal_cents, null);
    }
    /**
     * Today's price without the coupon. An edit that keeps the price of the booking never comes here
     * ({@see \AmeliaStay\Application\Booking\Service\RetainedStayPricingService}).
     *
     * @param Booking $booking        Booking being repriced.
     * @param int     $subtotal_cents New subtotal.
     * @param int     $step           Smallest unit of the currency in hundredths.
     */
    public function resolve_booked(Booking $booking, int $subtotal_cents, int $step): BookingCouponResolution
    {
        unset($booking, $step);
        return new BookingCouponResolution($subtotal_cents, null, \true);
    }
    /**
     * Nothing to write: no price has a coupon.
     *
     * @param Booking                 $booking    Saved booking.
     * @param BookingCouponResolution $resolution Coupon result of its price.
     */
    public function save_booked(Booking $booking, BookingCouponResolution $resolution): void
    {
        unset($booking, $resolution);
    }
}
