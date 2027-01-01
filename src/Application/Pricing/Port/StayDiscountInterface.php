<?php

/**
 * Stay-level discount of the shared pricing path.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Pricing\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\StayQuote;
use AmeliaStay\Application\Booking\DTO\StayQuoteContext;
use AmeliaStay\Application\Pricing\DTO\StayDiscountResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\LosDiscountSnapshot;
/**
 * Discounts a stay's gross nightly lines before the coupon. Quotes, bookings, edits and payment
 * amounts all price through one step that asks this port, so they cannot disagree. Core binds
 * {@see \AmeliaStay\Application\Pricing\Service\StoredStayDiscount}, which leaves every price it
 * is asked for gross; a module may bind its own discount. An edit that changes only the guests
 * keeps the booking's stored price and never asks this port.
 */
interface StayDiscountInterface
{
    /**
     * Discount a stay.
     *
     * @param NightlyRateAmount[]   $nights  Gross nightly lines, multiples of `$step`.
     * @param int|null              $plan_id Selected plan, null for a manual override.
     * @param int                   $step    Smallest unit of the currency in hundredths.
     * @param Booking|null          $booking Existing booking for a reprice.
     * @param StayQuoteContext|null $context Request-local cache.
     */
    public function apply(array $nights, ?int $plan_id, int $step, ?Booking $booking = null, ?StayQuoteContext $context = null): StayDiscountResult;
    /**
     * Store the discount a new or changed booking was priced with, inside the transaction that
     * saved the booking. Asked only when the price has a snapshot.
     *
     * @param Booking             $booking  Saved booking.
     * @param LosDiscountSnapshot $snapshot Discount setting and result of its price.
     */
    public function save_booked(Booking $booking, LosDiscountSnapshot $snapshot): void;
    /**
     * Nightly lines after the discount a stored booking snapshot froze, for the first-night
     * cancellation basis.
     *
     * @param NightlyRateAmount[] $nights   Gross nightly lines, multiples of `$step`.
     * @param string|null         $snapshot Stored `los_discount_snapshot` JSON.
     * @param int                 $step     Smallest unit of the currency in hundredths.
     * @return NightlyRateAmount[]
     */
    public function frozen_nightly_rates(array $nights, ?string $snapshot, int $step): array;
    /**
     * Fields the discount adds to a stay quote, such as an advertised longer stay; none in core.
     *
     * @param StayDiscountResult $discount      Discount of the quoted stay.
     * @param int                $nights        Stay length.
     * @param callable():int     $total_without Total of the same rate without the discount.
     * @return array<string, mixed>
     */
    public function quote_fields(StayDiscountResult $discount, int $nights, callable $total_without): array;
    /**
     * Fields the discount adds to an accommodation type in the search results; none in core.
     *
     * @param array<int, StayQuote> $quotes Quotes of the bookable plans.
     * @return array<string, mixed>
     */
    public function search_fields(array $quotes): array;
}
