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
/** Guest-supplied coupon; edits pass the booking's stored coupon instead ({@see BookingStoredCoupon}). */
final class BookingCouponCode implements \AmeliaStay\Application\Booking\DTO\BookingCouponInput
{
    /**
     * @var string|null
     * @readonly
     */
    public ?string $code;
    /**
     * @var string
     * @readonly
     */
    public string $email;
    /**
     * Constructor.
     *
     * @param string|null $code Optional coupon code.
     * @param string      $email Guest email.
     */
    public function __construct(?string $code, string $email)
    {
        $this->code = $code;
        $this->email = $email;
    }
    /**
     * Resolve the code after the LOS calculation.
     *
     * @param CouponQuoteInterface $service Coupon resolver.
     * @param int                  $subtotal Post-LOS subtotal.
     * @param int                  $nights Stay length.
     * @param int                  $step Smallest unit of the currency in hundredths.
     */
    public function resolve(CouponQuoteInterface $service, int $subtotal, int $nights, int $step): \AmeliaStay\Application\Booking\DTO\BookingCouponResolution
    {
        return $service->resolve($this->code, $subtotal, $nights, $this->email, $step);
    }
}
