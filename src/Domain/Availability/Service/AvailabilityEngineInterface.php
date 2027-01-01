<?php

/**
 * Port for stay and range availability checks.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\DateAvailabilityMap;
use DateTimeImmutable;
/**
 * Implemented by {@see AvailabilityEngine}.
 */
interface AvailabilityEngineInterface
{
    /**
     * Single stay: inventory, rates, and restrictions.
     *
     * @param AvailabilityQuery $query Stay request.
     */
    public function check_single(AvailabilityQuery $query): AvailabilityResult;
    /**
     * The same stay on several accommodation types and rate plans.
     *
     * Each result equals {@see self::check_single()} for that type and plan. What does not
     * depend on the pair is read once: a rate plan and its nightly rates once for all types,
     * occupancy, inventory and restrictions once per type. The priced path is always used.
     * In a transaction, all types are locked in id order before the first read.
     *
     * @param AvailabilityQuery $stay                   Stay request; its accommodation type and rate plan ids are ignored.
     * @param array<int, int>   $accommodation_type_ids Accommodation types to check.
     * @param array<int, int>   $rate_plan_ids          Rate plans to check.
     *
     * @return array<int, array<int, AvailabilityResult>> Results keyed by accommodation type id, then rate plan id, in the given orders.
     */
    public function check_stays(AvailabilityQuery $stay, array $accommodation_type_ids, array $rate_plan_ids): array;
    /**
     * Per-day inventory for a window (no restriction evaluation).
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int|null          $rate_plan_id Optional; when set, must be an active public plan for the property.
     * @param DateTimeImmutable $from         Range start (inclusive).
     * @param DateTimeImmutable $to           Range end (inclusive).
     */
    public function check_range(int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $from, DateTimeImmutable $to): DateAvailabilityMap;
    /**
     * Valid exclusive check-out dates for a fixed check-in (scoped, partial, or union).
     *
     * When `$accommodation_type_id` or `$rate_plan_id` is null, evaluates multiple accommodation/plan
     * combinations and OR-merges per date (see AMST-64). A lone `$rate_plan_id` with null
     * accommodation type evaluates that plan across all active public accommodation types.
     *
     * @param int               $property_id  Property id.
     * @param int|null          $accommodation_type_id Accommodation type id or null for all active public types.
     * @param int|null          $rate_plan_id Rate plan id or null for all eligible public plans.
     * @param DateTimeImmutable $check_in     Arrival (date-only UTC).
     * @param int               $max_nights   Candidate count (check_in+1 … check_in+max_nights).
     * @param int[]|null        $accommodation_type_ids Explicit active type subset, or null when omitted.
     *
     * @return array{checkout_options: array<string, array<string, mixed>>}
     */
    public function checkout_options(int $property_id, ?int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $check_in, int $max_nights, ?array $accommodation_type_ids = null): array;
}
