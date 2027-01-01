<?php

/**
 * Nightly rate persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Repository for NightlyRate entities (bulk operations).
 */
interface NightlyRateRepositoryInterface
{
    /**
     * Accommodation types with a stored rate on an eligible plan from the given night.
     *
     * @param EntityId           $property_id Property.
     * @param int[]              $accommodation_type_ids Active types.
     * @param int[]              $rate_plan_ids Eligible plans.
     * @param \DateTimeImmutable $from First eligible night in property time.
     * @return list<int>
     */
    public function accommodation_type_ids_with_rates(EntityId $property_id, array $accommodation_type_ids, array $rate_plan_ids, \DateTimeImmutable $from): array;
    /**
     * Explicitly replace a manual override, or its calculated restored value.
     * Caller must hold the property pricing transaction lock.
     *
     * @param NightlyRate $rate Validated target row.
     */
    public function save_override(NightlyRate $rate): void;
    /**
     * Get the rate grid for a property and date range.
     *
     * Returns structured data: [accommodation_type_id => [date => [rate_plan_id => {amount, amount_adjusted}]]].
     *
     * @param EntityId   $property_id   Property id.
     * @param DateRange  $range         Date range (max 90 days).
     * @param int[]|null $accommodation_type_ids Optional accommodation type id filter.
     * @param int[]|null $rate_plan_ids Optional rate plan id filter.
     *
     * @return array<int, array<string, array<int, array{amount: string, amount_adjusted: string}>>>
     */
    public function find_grid(EntityId $property_id, DateRange $range, ?array $accommodation_type_ids = null, ?array $rate_plan_ids = null): array;
    /**
     * Bulk upsert nightly rates.
     *
     * Uses INSERT ... ON DUPLICATE KEY UPDATE on the unique (rate_plan_id, accommodation_type_id, date) key.
     *
     * @param NightlyRate[] $nightly_rates Array of nightly rate entities.
     *
     * @return int Number of affected rows.
     */
    public function bulk_upsert(array $nightly_rates): int;
    /**
     * Load nightly rate rows for a rate plan and date range, optionally filtered by accommodation types.
     *
     * @param EntityId  $property_id    Property id.
     * @param EntityId  $rate_plan_id   Rate plan id (usually parent).
     * @param DateRange $range          Inclusive date range.
     * @param int[]     $accommodation_type_ids  Accommodation type ids; empty = all accommodation types.
     *
     * @return NightlyRateCollection
     */
    public function find_for_plan_in_range(EntityId $property_id, EntityId $rate_plan_id, DateRange $range, array $accommodation_type_ids = array()): \AmeliaStay\Domain\RatePlan\Repository\NightlyRateCollection;
    /**
     * Delete auto-derived nightly rows (is_override = 0) for a plan in an inclusive date range.
     *
     * Used before derived recomputation so stale keys disappear when the parent grid shrinks.
     * Manual overrides (is_override = 1) are preserved.
     *
     * @param EntityId  $property_id    Property id.
     * @param EntityId  $rate_plan_id   Derived rate plan id.
     * @param DateRange $range          Inclusive dates.
     * @param int[]     $accommodation_type_ids  When non-empty, limit deletes to these accommodation types; empty = all accommodation types.
     *
     * @return int Number of deleted rows.
     */
    public function delete_non_override_for_plan_in_range(EntityId $property_id, EntityId $rate_plan_id, DateRange $range, array $accommodation_type_ids = array()): int;
}
