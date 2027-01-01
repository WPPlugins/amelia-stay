<?php

/**
 * Booking coupon resolution result.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\CouponApplication;
/**
 * Contains coupon-adjusted subtotal and optional coupon application.
 */
final class BookingCouponResolution
{
    /**
     * @var int
     */
    public int $subtotal_cents;
    /**
     * @var CouponApplication|null
     */
    public ?CouponApplication $application;
    /**
     * @var bool
     * @readonly
     */
    public bool $clears_booked = \false;
    /**
     * Constructor.
     *
     * @param int                    $subtotal_cents Subtotal after coupon adjustment.
     * @param CouponApplication|null $application    Applied coupon result.
     * @param bool                   $clears_booked  Whether an edited booking loses the coupon it has.
     */
    public function __construct(int $subtotal_cents, ?CouponApplication $application, bool $clears_booked = \false)
    {
        $this->subtotal_cents = $subtotal_cents;
        $this->application = $application;
        $this->clears_booked = $clears_booked;
    }
}
