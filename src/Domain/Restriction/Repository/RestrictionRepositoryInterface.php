<?php

/**
 * Restriction persistence port.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Restriction\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Restriction\Entity\Restriction;
use DateTimeImmutable;
/**
 * Loads and persists `amst_restrictions` rows.
 */
interface RestrictionRepositoryInterface
{
    /**
     * Rows applicable to a stay for evaluation (rate-plan filter applied in SQL).
     *
     * Includes `rate_plan_id IS NULL` and matching `rate_plan_id`.
     * Stay dates from check-in through exclusive check-out (inclusive of check-out for CTD rows).
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int               $rate_plan_id Rate plan id.
     * @param DateTimeImmutable $check_in     Inclusive start date.
     * @param DateTimeImmutable $check_out    Inclusive end through departure calendar day.
     *
     * @return Restriction[]
     */
    public function find_for_stay(int $property_id, int $accommodation_type_id, int $rate_plan_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): array;
    /**
     * Effective restrictions of one accommodation type for several rate plans.
     *
     * For each plan the rows equal {@see self::find_for_stay()}; the stored rows are read
     * once for the type instead of once per plan.
     *
     * @param int               $property_id           Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param array<int, int>   $rate_plan_ids         Rate plan ids.
     * @param DateTimeImmutable $check_in              Inclusive start date.
     * @param DateTimeImmutable $check_out             Inclusive end through departure calendar day.
     *
     * @return array<int, Restriction[]> Rows keyed by rate plan id.
     */
    public function find_for_stay_by_plan(int $property_id, int $accommodation_type_id, array $rate_plan_ids, DateTimeImmutable $check_in, DateTimeImmutable $check_out): array;
    /**
     * Property + accommodation type slice for admin GET (optional plan filter).
     *
     * When `$rate_plan_id` is null, returns every row for the accommodation type in range.
     * When set, returns rows where `rate_plan_id` is null or equals `$rate_plan_id`.
     *
     * @param int               $property_id   Property id.
     * @param int               $accommodation_type_id  Accommodation type id.
     * @param DateTimeImmutable $from          Inclusive range start.
     * @param DateTimeImmutable $to            Inclusive range end.
     * @param int|null          $rate_plan_id  Optional plan filter.
     *
     * @return Restriction[]
     */
    public function find_by_property_accommodation_type_and_date_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $rate_plan_id = null): array;
    /**
     * Every restriction row of a property in an inclusive date range, in one read.
     *
     * Rows of all accommodation types and rate plans (including type-wide rows); callers
     * resolve the effective rules per type and plan.
     *
     * @param int               $property_id Property id.
     * @param DateTimeImmutable $from        Inclusive range start.
     * @param DateTimeImmutable $to          Inclusive range end.
     *
     * @return Restriction[]
     */
    public function find_by_property_and_date_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array;
    /**
     * Upsert one row (insert or update on unique key).
     *
     * @param Restriction $restriction Entity to persist.
     *
     * @return Restriction Persisted entity.
     */
    public function save(Restriction $restriction): Restriction;
    /**
     * Upsert many rows atomically.
     *
     * @param Restriction[] $restrictions Rows to write.
     */
    public function save_bulk(array $restrictions): void;
    /**
     * Delete restrictions in the inclusive date range for the slice.
     *
     * @param int               $property_id   Property id.
     * @param int               $accommodation_type_id  Accommodation type id.
     * @param int|null          $rate_plan_id  Null = all rows for accommodation type; else plan id.
     * @param DateTimeImmutable $from          Inclusive from.
     * @param DateTimeImmutable $to            Inclusive to.
     *
     * @return int Rows deleted.
     */
    public function delete_for_range(int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $from, DateTimeImmutable $to): int;
}
