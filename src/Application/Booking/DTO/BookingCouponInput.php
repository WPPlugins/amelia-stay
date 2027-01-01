<?php

/**
 * Length-of-stay pricing support.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\CouponQuoteInterface;
/** A code to resolve at checkout ({@see BookingCouponCode}) or the coupon a booking keeps on an edit ({@see BookingStoredCoupon}). */
interface BookingCouponInput
{
    /**
     * Resolve against the post-LOS subtotal.
     *
     * @param CouponQuoteInterface $service Coupon resolver.
     * @param int                  $subtotal Post-LOS subtotal.
     * @param int                  $nights Stay length.
     * @param int                  $step Smallest unit of the currency in hundredths.
     */
    public function resolve(CouponQuoteInterface $service, int $subtotal, int $nights, int $step): \AmeliaStay\Application\Booking\DTO\BookingCouponResolution;
}
