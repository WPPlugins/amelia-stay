<?php

/**
 * Discounts an edit takes off a booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
/** Shown in the price preview, so staff know why the total goes up before they save. */
final class BookingRemovedDiscounts
{
    /**
     * Booked discounts the new price no longer has; read before the price is applied.
     *
     * @param Booking                 $booking Booking as stored.
     * @param AccommodationPrice|null $price   New price, null when the stored price is kept.
     * @return list<array{type:string,code:string|null,amount_cents:int}>
     */
    public static function from(Booking $booking, ?\AmeliaStay\Application\Booking\DTO\AccommodationPrice $price): array
    {
        $removed = array();
        if (null === $price) {
            return $removed;
        }
        $los = $booking->financials->get_los_discount_cents();
        if ($los > 0 && 0 === $price->los['discount_cents']) {
            $removed[] = self::row('los_discount', null, $los);
        }
        if ($price->coupon->clears_booked) {
            $stored = \AmeliaStay\Application\Booking\DTO\BookingCouponFields::from_booking($booking)['coupon'];
            $amount = $stored['amount_cents'] ?? self::unreadable_coupon_cents($booking);
            if ($amount > 0) {
                $removed[] = self::row('coupon', $stored['code'] ?? null, $amount);
            }
        }
        return $removed;
    }
    /**
     * One removed discount.
     *
     * @param string      $type         `los_discount` or `coupon`.
     * @param string|null $code         Coupon code when it can be read.
     * @param int         $amount_cents Booked discount.
     * @return array{type:string,code:string|null,amount_cents:int}
     */
    private static function row(string $type, ?string $code, int $amount_cents): array
    {
        return array('type' => $type, 'code' => $code, 'amount_cents' => $amount_cents);
    }
    /**
     * Coupon discount of a booking whose snapshot cannot be read: the part of the nightly amounts
     * that is neither charged nor taken off by the length-of-stay discount.
     *
     * @param Booking $booking Booking as stored.
     */
    private static function unreadable_coupon_cents(Booking $booking): int
    {
        $stored = $booking->snapshots->coupon;
        if (null === $stored || '' === $stored) {
            return 0;
        }
        $financials = $booking->financials;
        $charged = $financials->get_stay_total_cents() - $financials->get_tax_amount_cents() - $financials->get_fee_amount_cents();
        return \max(0, $booking->items->subtotal_cents() - $financials->get_los_discount_cents() - $charged);
    }
}
