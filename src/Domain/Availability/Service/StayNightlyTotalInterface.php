<?php

/**
 * Contract for building nightly rate lines and a stay total.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use DateTimeImmutable;
/**
 * Builds nightly rate lines and total cents for a priced stay.
 */
interface StayNightlyTotalInterface
{
    /**
     * Computes per-night amounts and their sum for the stay window.
     *
     * @param AvailabilityQuery                                                             $query          Stay request.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay           Normalised dates.
     * @param int                                                                           $min_remaining  Tightest-night inventory.
     *
     * @return AvailabilityResult|array{lines: array<int, NightlyRateAmount>, total: int}
     */
    public function total(AvailabilityQuery $query, array $stay, int $min_remaining);
    /**
     * Nightly rates of one rate plan for the nights of a stay, for several accommodation types.
     *
     * The departure day is not a night and is not read.
     *
     * @param int                                                                           $property_id            Property id.
     * @param int                                                                           $rate_plan_id           Rate plan id.
     * @param array<int, int>                                                               $accommodation_type_ids Accommodation types to read.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay                   Normalised dates.
     *
     * @return array<int, \AmeliaStay\Domain\RatePlan\Entity\NightlyRate>
     */
    public function rates(int $property_id, int $rate_plan_id, array $accommodation_type_ids, array $stay): array;
    /**
     * Per-night amounts and their sum from rates that are already loaded.
     *
     * Same outcome as {@see self::total()} when `$rates` holds the plan's rates for the stay;
     * rates of other accommodation types in the list are ignored.
     *
     * @param AvailabilityQuery                                                             $query         Stay request.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay          Normalised dates.
     * @param int                                                                           $min_remaining Tightest-night inventory.
     * @param array<int, \AmeliaStay\Domain\RatePlan\Entity\NightlyRate>                    $rates         Rates from {@see self::rates()}.
     *
     * @return AvailabilityResult|array{lines: array<int, NightlyRateAmount>, total: int}
     */
    public function total_of(AvailabilityQuery $query, array $stay, int $min_remaining, array $rates);
}
