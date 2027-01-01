<?php

/**
 * Resolves accommodation type × rate plan combinations for checkout-options (AMST-64).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use DateInterval;
use DateTimeImmutable;
/**
 * Lists active public accommodation types and plans and builds Cartesian combinations.
 */
final class CheckoutOptionsScopeResolver
{
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Page size when listing accommodation types / rate plans for union and partial scopes.
     * Multiple pages are fetched until a short page is returned.
     */
    private const LIST_PAGE_SIZE = 500;
    /**
     * Constructor.
     *
     * @param RatePlanRepositoryInterface          $rate_plans Rate plans.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types.
     */
    public function __construct(RatePlanRepositoryInterface $rate_plans, AccommodationTypeRepositoryInterface $accommodation_types)
    {
        $this->rate_plans = $rate_plans;
        $this->accommodation_types = $accommodation_types;
    }
    /**
     * Accommodation type and rate plan pairs to evaluate for checkout options.
     *
     * @param int        $property_id  Property id.
     * @param int|null   $accommodation_type_id Accommodation type id or null for union / rate-plan-only mode.
     * @param int|null   $rate_plan_id Rate plan id or null for partial / union mode.
     * @param int[]|null $accommodation_type_ids Validated active type subset, or null when omitted.
     *
     * @return list<array{0:int,1:int}>
     */
    public function resolve_combinations(int $property_id, ?int $accommodation_type_id, ?int $rate_plan_id, ?array $accommodation_type_ids = null): array
    {
        if (null !== $accommodation_type_ids) {
            return $this->combos_type_subset($property_id, $accommodation_type_ids, $rate_plan_id);
        }
        if (null !== $accommodation_type_id && null !== $rate_plan_id) {
            return array(array($accommodation_type_id, $rate_plan_id));
        }
        $plan_ids = $this->sorted_public_plan_ids_for_property($property_id);
        if (array() === $plan_ids) {
            return array();
        }
        if (null !== $accommodation_type_id) {
            return $this->combos_accommodation_type_with_all_public_plans($accommodation_type_id, $plan_ids);
        }
        if (null !== $rate_plan_id) {
            return $this->combos_public_rate_plan_across_accommodation_types($property_id, $rate_plan_id, $plan_ids);
        }
        return $this->combos_full_property_union($property_id, $plan_ids);
    }
    /**
     * Restrict the usual ordered type and plan combinations to an explicit subset.
     *
     * @param int      $property_id Property id.
     * @param int[]    $type_ids Validated active type ids.
     * @param int|null $rate_plan_id Optional public plan filter.
     * @return list<array{0:int,1:int}>
     */
    private function combos_type_subset(int $property_id, array $type_ids, ?int $rate_plan_id): array
    {
        $type_ids = array_values(array_unique($type_ids));
        sort($type_ids, \SORT_NUMERIC);
        $plan_ids = $this->sorted_public_plan_ids_for_property($property_id);
        if (null !== $rate_plan_id) {
            $plan_ids = array_values(array_intersect($plan_ids, array($rate_plan_id)));
        }
        $out = array();
        foreach ($type_ids as $type_id) {
            $out = array_merge($out, $this->combos_accommodation_type_with_all_public_plans($type_id, $plan_ids));
        }
        return $out;
    }
    /**
     * One accommodation type paired with every public plan id.
     *
     * @param int        $accommodation_type_id Accommodation type id.
     * @param array<int> $plan_ids     Public plan ids.
     *
     * @return list<array{0:int,1:int}>
     */
    private function combos_accommodation_type_with_all_public_plans(int $accommodation_type_id, array $plan_ids): array
    {
        $out = array();
        foreach ($plan_ids as $pid) {
            $out[] = array($accommodation_type_id, $pid);
        }
        return $out;
    }
    /**
     * Every active accommodation type paired with a single public plan (rate-plan-only scope).
     *
     * @param int        $property_id  Property id.
     * @param int        $rate_plan_id Rate plan id.
     * @param array<int> $plan_ids     Public plan ids for the property.
     *
     * @return list<array{0:int,1:int}>
     */
    private function combos_public_rate_plan_across_accommodation_types(int $property_id, int $rate_plan_id, array $plan_ids): array
    {
        if (!in_array($rate_plan_id, $plan_ids, \true)) {
            return array();
        }
        $out = array();
        foreach ($this->sorted_active_accommodation_type_ids_for_property($property_id) as $rid) {
            $out[] = array($rid, $rate_plan_id);
        }
        return $out;
    }
    /**
     * Cartesian product of active accommodation types and public plans (full union).
     *
     * @param int        $property_id Property id.
     * @param array<int> $plan_ids    Public plan ids.
     *
     * @return list<array{0:int,1:int}>
     */
    private function combos_full_property_union(int $property_id, array $plan_ids): array
    {
        $out = array();
        $accommodation_ids = $this->sorted_active_accommodation_type_ids_for_property($property_id);
        foreach ($accommodation_ids as $rid) {
            foreach ($plan_ids as $pid) {
                $out[] = array($rid, $pid);
            }
        }
        return $out;
    }
    /**
     * Candidate exclusive check-out calendar keys.
     *
     * @param DateTimeImmutable $check_in   Arrival (date-only UTC).
     * @param int               $max_nights Maximum length in nights.
     *
     * @return list<string> Y-m-d exclusive check-out dates.
     */
    public function candidate_checkout_date_keys(DateTimeImmutable $check_in, int $max_nights): array
    {
        $keys = array();
        for ($i = 1; $i <= $max_nights; $i++) {
            $d = $check_in->add(new DateInterval('P' . $i . 'D'));
            $keys[] = $d->format('Y-m-d');
        }
        return $keys;
    }
    /**
     * Active accommodation type ids for a property, sorted ascending.
     *
     * @param int $property_id Property id.
     *
     * @return list<int>
     */
    private function sorted_active_accommodation_type_ids_for_property(int $property_id): array
    {
        $ids = array();
        $offset = 0;
        do {
            $coll = $this->accommodation_types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(LifecycleStatus::Active()->value, self::LIST_PAGE_SIZE, $offset, AccommodationTypeQueryFilter::ORDER_SORT_ASC));
            foreach ($coll->all() as $rt) {
                $rid = $rt->id();
                if (null !== $rid) {
                    $ids[] = $rid;
                }
            }
            $page_rows = $coll->count();
            $offset = $offset + self::LIST_PAGE_SIZE;
        } while (self::LIST_PAGE_SIZE === $page_rows);
        $ids = array_values(array_unique($ids));
        sort($ids, \SORT_NUMERIC);
        return $ids;
    }
    /**
     * Active public-bookable rate plan ids for a property, sorted ascending.
     *
     * @param int $property_id Property id.
     *
     * @return list<int>
     */
    private function sorted_public_plan_ids_for_property(int $property_id): array
    {
        $ids = array();
        $offset = 0;
        do {
            $coll = $this->rate_plans->find_by_property(new EntityId($property_id), new RatePlanQueryFilter(LifecycleStatus::Active()->value, \true, self::LIST_PAGE_SIZE, $offset, RatePlanQueryFilter::ORDER_SORT_ASC));
            foreach ($coll->all() as $rp) {
                if (!$rp->is_eligible_for_public_booking()) {
                    continue;
                }
                $id = $rp->get_id();
                if (null !== $id) {
                    $ids[] = $id;
                }
            }
            $page_rows = $coll->count();
            $offset = $offset + self::LIST_PAGE_SIZE;
        } while (self::LIST_PAGE_SIZE === $page_rows);
        $ids = array_values(array_unique($ids));
        sort($ids, \SORT_NUMERIC);
        return $ids;
    }
}
