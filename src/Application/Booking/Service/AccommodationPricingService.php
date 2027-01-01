<?php

/**
 * Length-of-stay pricing support.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\CouponQuoteInterface;
use AmeliaStay\Application\Booking\DTO\AccommodationPrice;
use AmeliaStay\Application\Booking\DTO\BookingCouponInput;
use AmeliaStay\Application\Booking\DTO\BookingCouponResolution;
use AmeliaStay\Application\Booking\DTO\StayQuote;
use AmeliaStay\Application\Booking\DTO\StayQuoteContext;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Application\Pricing\Port\StayDiscountInterface;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/** The one accommodation pricing step: gross nights, the stay discount, then coupon. */
final class AccommodationPricingService
{
    /**
     * @var StayDiscountInterface
     */
    private StayDiscountInterface $discounts;
    /**
     * @var CouponQuoteInterface
     */
    private CouponQuoteInterface $coupons;
    /**
     * Constructor.
     *
     * @param StayDiscountInterface $discounts Stay discount service.
     * @param CouponQuoteInterface  $coupons Coupon resolver.
     */
    public function __construct(StayDiscountInterface $discounts, CouponQuoteInterface $coupons)
    {
        $this->discounts = $discounts;
        $this->coupons = $coupons;
    }
    /**
     * Price a stay: the stay discount port decides the discount, the coupon applies after it.
     *
     * Nightly amounts, the stay discount and the coupon discount are rounded to the currency's
     * smallest unit (whole yen for JPY), so the folio adds up to what the gateway charges.
     *
     * @param NightlyRateAmount[]     $nights Gross nightly lines.
     * @param int|null                $plan_id Selected plan, null for a manual override.
     * @param BookingCouponInput|null $coupon Optional coupon resolution strategy.
     * @param Booking|null            $booking Existing booking for a reprice.
     * @param StayQuoteContext|null   $context Request-local resolution cache.
     * @param string|null             $currency Property currency; defaults to the context's, then the booking's.
     */
    public function price(array $nights, ?int $plan_id, ?BookingCouponInput $coupon = null, ?Booking $booking = null, ?StayQuoteContext $context = null, ?string $currency = null): AccommodationPrice
    {
        $step = CurrencyMinorUnits::step($currency ?? $context->currency ?? (($nullsafeVariable1 = $booking) ? $nullsafeVariable1->financials->get_currency() : null) ?? '');
        $nights = $this->rounded_nights($nights, $step);
        $discount = $this->discounts->apply($nights, $plan_id, $step, $booking, $context);
        $after = $discount->subtotal_before_cents - $discount->discount_cents;
        $resolved = null === $coupon ? new BookingCouponResolution($after, null) : $coupon->resolve($this->coupons, $after, count($nights), $step);
        return new AccommodationPrice($discount, $resolved);
    }
    /**
     * Store the discounts of a price next to its saved booking, inside the caller's transaction.
     *
     * A price without a stay discount clears the recorded one, and a price that takes the coupon
     * off clears the recorded coupon; what a price applied is stored by the port that applied it.
     *
     * @param AccommodationPrice         $price    Price the booking was saved with.
     * @param Booking                    $booking  Saved booking.
     * @param BookingRepositoryInterface $bookings Scoped persistence.
     */
    public function save_booked(AccommodationPrice $price, Booking $booking, BookingRepositoryInterface $bookings): void
    {
        if (null === $price->snapshot) {
            $bookings->clear_los_discount((int) $booking->id, $booking->property_id);
        } else {
            $this->discounts->save_booked($booking, $price->snapshot);
        }
        if ($price->coupon->clears_booked) {
            $bookings->clear_coupon_application((int) $booking->id, $booking->property_id);
        } else {
            $this->coupons->save_booked($booking, $price->coupon);
        }
    }
    /**
     * Fields the stay discount adds to a quote.
     *
     * @param AccommodationPrice $price         Price of the quoted stay.
     * @param int                $nights        Stay length.
     * @param callable():int     $total_without Total of the same rate without the stay discount.
     * @return array<string, mixed>
     */
    public function discount_fields(AccommodationPrice $price, int $nights, callable $total_without): array
    {
        return $this->discounts->quote_fields($price->discount, $nights, $total_without);
    }
    /**
     * Fields the stay discount adds to an accommodation type in the search results.
     *
     * @param array<int, StayQuote> $quotes Quotes of the bookable plans.
     * @return array<string, mixed>
     */
    public function search_discount_fields(array $quotes): array
    {
        return $this->discounts->search_fields($quotes);
    }
    /**
     * Nightly lines rounded to the currency's smallest unit.
     *
     * @param NightlyRateAmount[] $nights Gross nightly lines.
     * @param int                 $step   Smallest unit in hundredths.
     * @return NightlyRateAmount[]
     */
    private function rounded_nights(array $nights, int $step): array
    {
        if ($step <= 1) {
            return $nights;
        }
        return array_map(static fn(NightlyRateAmount $night): NightlyRateAmount => new NightlyRateAmount($night->date(), CurrencyMinorUnits::round_to_step($night->amount_cents(), $step)), $nights);
    }
}
