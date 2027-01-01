<?php

/**
 * Length-of-stay pricing support.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\DTO\StayDiscountResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingFinancials;
use AmeliaStay\Domain\Booking\ValueObject\LosDiscountSnapshot;
/** Gross nights, the stay discount and the subsequent coupon application. */
final class AccommodationPrice
{
    /**
     * @var StayDiscountResult
     * @readonly
     */
    public StayDiscountResult $discount;
    /**
     * @var BookingCouponResolution
     * @readonly
     */
    public \AmeliaStay\Application\Booking\DTO\BookingCouponResolution $coupon;
    /**
     * Stay discount totals and nightly lines.
     *
     * @var array{applied: array{min_nights:int,value:int}|null,discount_cents:int,subtotal_before_cents:int,subtotal_after_cents:int,nightly_rates:NightlyRateAmount[]}
     * @readonly
     */
    public array $los;
    /**
     * Snapshot the booking keeps, null without a stay discount setting.
     *
     * @var LosDiscountSnapshot|null
     * @readonly
     */
    public ?LosDiscountSnapshot $snapshot;
    /**
     * Constructor.
     *
     * @param StayDiscountResult      $discount Stay discount result.
     * @param BookingCouponResolution $coupon   Coupon applied after the stay discount.
     */
    public function __construct(StayDiscountResult $discount, \AmeliaStay\Application\Booking\DTO\BookingCouponResolution $coupon)
    {
        $this->discount = $discount;
        $this->coupon = $coupon;
        $this->los = $discount->to_array();
        $this->snapshot = $discount->snapshot;
    }
    /**
     * Post-LOS lines used for charge pricing before the existing coupon spread.
     *
     * @return NightlyRateAmount[]
     */
    public function nightly_rates(): array
    {
        return $this->los['nightly_rates'];
    }
    /**
     * Apply before policy calculation so first-night deposits see the LOS snapshot. The booking's
     * coupon takes the outcome of the new price, so the preview, the save and a reload agree.
     *
     * @param Booking $booking Priced aggregate.
     */
    public function apply(Booking $booking): void
    {
        $financials = $booking->financials;
        $booking->financials = new BookingFinancials($financials->get_total_amount_cents(), $financials->get_tax_amount_cents(), $financials->get_fee_amount_cents(), $financials->get_deposit_amount_cents(), $financials->get_currency(), $this->los['discount_cents'], $financials->get_extras_amount_cents());
        $booking->snapshots->los_discount = ($nullsafeVariable1 = $this->snapshot) ? $nullsafeVariable1->to_json() : null;
        if ($this->coupon->clears_booked) {
            $booking->snapshots->coupon = null;
        } elseif (null !== $this->coupon->application) {
            $booking->snapshots->coupon = $this->coupon->application->to_json();
        }
    }
    /**
     * New public fields, keeping existing totals unchanged.
     *
     * @return array<string,mixed>
     */
    public function fields(): array
    {
        return \AmeliaStay\Application\Booking\DTO\BookingLosDiscountFields::from_snapshot($this->snapshot, $this->los['subtotal_before_cents']);
    }
    /**
     * The coupon this price applied after LOS, for the quote of a checkout (AMST-434).
     *
     * @return array<string,mixed>
     */
    public function coupon_fields(): array
    {
        return \AmeliaStay\Application\Booking\DTO\BookingCouponFields::from_application($this->coupon->application);
    }
}
