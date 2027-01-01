<?php

/**
 * Stay discount of a price: none, and a booking that has one keeps it.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Pricing\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\StayQuote;
use AmeliaStay\Application\Booking\DTO\StayQuoteContext;
use AmeliaStay\Application\Pricing\DTO\StayDiscountResult;
use AmeliaStay\Application\Pricing\Port\StayDiscountInterface;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\LosDiscountSnapshot;
/**
 * A calculated price is the sum of its nights. A booking stored with a discount stays correct: an
 * edit that changes only the guests keeps the stored price and never comes here
 * ({@see \AmeliaStay\Application\Booking\Service\RetainedStayPricingService}). New dates, another
 * accommodation type or rate plan, or a manual nightly rate give a new price without it.
 */
final class StoredStayDiscount implements StayDiscountInterface
{
    /**
     * The nightly prices as they are.
     *
     * @param NightlyRateAmount[]   $nights  Gross nightly lines.
     * @param int|null              $plan_id Selected plan, null for a manual override.
     * @param int                   $step    Smallest unit of the currency in hundredths.
     * @param Booking|null          $booking Existing booking for a reprice.
     * @param StayQuoteContext|null $context Request-local cache.
     */
    public function apply(array $nights, ?int $plan_id, int $step, ?Booking $booking = null, ?StayQuoteContext $context = null): StayDiscountResult
    {
        unset($plan_id, $step, $booking, $context);
        return StayDiscountResult::none($nights);
    }
    /**
     * Nothing to write: no price has a stay discount.
     *
     * @param Booking             $booking  Saved booking.
     * @param LosDiscountSnapshot $snapshot Discount setting and result of its price.
     */
    public function save_booked(Booking $booking, LosDiscountSnapshot $snapshot): void
    {
        unset($booking, $snapshot);
    }
    /**
     * The lines as given: a calculated price has no stay discount.
     *
     * @param NightlyRateAmount[] $nights   Gross nightly lines.
     * @param string|null         $snapshot Stored snapshot JSON.
     * @param int                 $step     Smallest unit of the currency in hundredths.
     * @return NightlyRateAmount[]
     */
    public function frozen_nightly_rates(array $nights, ?string $snapshot, int $step): array
    {
        unset($snapshot, $step);
        return $nights;
    }
    /**
     * No extra quote field.
     *
     * @param StayDiscountResult $discount      Discount of the quoted stay.
     * @param int                $nights        Stay length.
     * @param callable():int     $total_without Total without the discount.
     * @return array<string, mixed>
     */
    public function quote_fields(StayDiscountResult $discount, int $nights, callable $total_without): array
    {
        unset($discount, $nights, $total_without);
        return array();
    }
    /**
     * No extra search field.
     *
     * @param array<int, StayQuote> $quotes Quotes of the bookable plans.
     * @return array<string, mixed>
     */
    public function search_fields(array $quotes): array
    {
        unset($quotes);
        return array();
    }
}
