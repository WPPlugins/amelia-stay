<?php

/**
 * Domain service: inventory + restrictions + nightly rates for a stay.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\DateAvailabilityMap;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Coordinates availability checks across inventory, locks, rates, and restrictions.
 */
final class AvailabilityEngine implements \AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface
{
    /**
     * Inventory queries.
     *
     * @var AvailabilityRepositoryInterface
     */
    private AvailabilityRepositoryInterface $availability;
    /**
     * Restriction rows.
     *
     * @var RestrictionRepositoryInterface
     */
    private RestrictionRepositoryInterface $restrictions;
    /**
     * Restriction rules.
     *
     * @var RestrictionEvaluator
     */
    private RestrictionEvaluator $evaluator;
    /**
     * Nightly grid.
     *
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $nightly_rates;
    /**
     * Rate plan metadata.
     *
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Accommodation type + buffer repository.
     *
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Current instant provider.
     *
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock_provider;
    /**
     * Checkout scope (accommodation/plan combinations and date keys).
     *
     * @var CheckoutOptionsScopeResolver
     */
    private \AmeliaStay\Domain\Availability\Service\CheckoutOptionsScopeResolver $checkout_scope_resolver;
    /**
     * OR-merge checkout option maps across combinations.
     *
     * @var CheckoutOptionsMerger
     */
    private \AmeliaStay\Domain\Availability\Service\CheckoutOptionsMerger $checkout_merger;
    /**
     * Inventory-only restriction pass (extracted to keep engine complexity in check).
     *
     * @var InventoryOnlyRestrictionFinisher
     */
    private \AmeliaStay\Domain\Availability\Service\InventoryOnlyRestrictionFinisher $inventory_only_finisher;
    /**
     * Occupancy violation resolver.
     *
     * @var OccupancyRestrictionResolver
     */
    private \AmeliaStay\Domain\Availability\Service\OccupancyRestrictionResolver $occupancy_resolver;
    /**
     * Rate plan eligibility validator.
     *
     * @var StayRatePlanValidatorInterface
     */
    private \AmeliaStay\Domain\Availability\Service\StayRatePlanValidatorInterface $rate_plan_validator;
    /**
     * Minimum inventory floor across stay nights.
     *
     * @var StayInventoryFloorInterface
     */
    private \AmeliaStay\Domain\Availability\Service\StayInventoryFloorInterface $inventory_floor;
    /**
     * Nightly rate lines and total.
     *
     * @var StayNightlyTotalInterface
     */
    private \AmeliaStay\Domain\Availability\Service\StayNightlyTotalInterface $nightly_total;
    /**
     * Constructor.
     *
     * @param AvailabilityRepositoryInterface      $availability    Inventory queries.
     * @param RestrictionRepositoryInterface       $restrictions    Restriction rows.
     * @param RestrictionEvaluator                 $evaluator       Restriction rules.
     * @param NightlyRateRepositoryInterface       $nightly_rates   Nightly grid.
     * @param RatePlanRepositoryInterface          $rate_plans      Rate plan metadata.
     * @param AccommodationTypeRepositoryInterface $accommodation_types      Accommodation type + buffer.
     * @param ClockProviderInterface               $clock_provider  Current instant at use time.
     */
    public function __construct(AvailabilityRepositoryInterface $availability, RestrictionRepositoryInterface $restrictions, RestrictionEvaluator $evaluator, NightlyRateRepositoryInterface $nightly_rates, RatePlanRepositoryInterface $rate_plans, AccommodationTypeRepositoryInterface $accommodation_types, ClockProviderInterface $clock_provider)
    {
        $this->availability = $availability;
        $this->restrictions = $restrictions;
        $this->evaluator = $evaluator;
        $this->nightly_rates = $nightly_rates;
        $this->rate_plans = $rate_plans;
        $this->accommodation_types = $accommodation_types;
        $this->clock_provider = $clock_provider;
        $this->checkout_scope_resolver = new \AmeliaStay\Domain\Availability\Service\CheckoutOptionsScopeResolver($this->rate_plans, $this->accommodation_types);
        $this->checkout_merger = new \AmeliaStay\Domain\Availability\Service\CheckoutOptionsMerger(new \AmeliaStay\Domain\Availability\Service\CheckoutOptionComboEvaluator($this->availability, $this->restrictions, $this->evaluator, $this->rate_plans, $this->nightly_rates, $this->accommodation_types, $this->clock_provider));
        $this->inventory_only_finisher = new \AmeliaStay\Domain\Availability\Service\InventoryOnlyRestrictionFinisher($this->restrictions, $this->evaluator, $this->clock_provider);
        $this->occupancy_resolver = new \AmeliaStay\Domain\Availability\Service\OccupancyRestrictionResolver();
        $this->rate_plan_validator = new \AmeliaStay\Domain\Availability\Service\StayRatePlanValidator($this->rate_plans);
        $this->inventory_floor = new \AmeliaStay\Domain\Availability\Service\StayInventoryFloor($this->availability, $this->clock_provider);
        $this->nightly_total = new \AmeliaStay\Domain\Availability\Service\StayNightlyTotal($this->nightly_rates);
    }
    /**
     * Single stay: inventory, rates, and restrictions.
     *
     * @param AvailabilityQuery $query Stay and transactional context.
     */
    public function check_single(AvailabilityQuery $query): AvailabilityResult
    {
        return $this->check_single_flow($query);
    }
    /**
     * Single stay flow implementation.
     *
     * @param AvailabilityQuery $query Stay and transactional context.
     */
    private function check_single_flow(AvailabilityQuery $query): AvailabilityResult
    {
        $stay = $this->normalize_stay_dates($query);
        if ($stay instanceof AvailabilityResult) {
            return $stay;
        }
        // The lock comes before the first plain read of this check: the counts read after it is
        // granted include every booking committed while this request waited, provided nothing
        // was read earlier in the transaction. A caller that reads first (loading a booking to
        // change it) must take this lock itself before that read; locking again here is a no-op.
        if ($query->context->in_transaction && $query->accommodation_type_id > 0) {
            $this->availability->lock_accommodations_for_update($query->property_id, $query->accommodation_type_id);
        }
        $accommodation = $this->require_active_accommodation_row($query);
        if ($accommodation instanceof AvailabilityResult) {
            return $accommodation;
        }
        if ($query->context->inventory_only) {
            return $this->run_inventory_only_branch($query, $accommodation, $stay);
        }
        return $this->run_full_priced_branch($query, $accommodation, $stay);
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityQuery $stay                   Stay request; its accommodation type and rate plan ids are ignored.
     * @param array<int, int>   $accommodation_type_ids Accommodation types to check.
     * @param array<int, int>   $rate_plan_ids          Rate plans to check.
     */
    public function check_stays(AvailabilityQuery $stay, array $accommodation_type_ids, array $rate_plan_ids): array
    {
        $type_ids = \array_values(\array_unique(\array_map('intval', $accommodation_type_ids)));
        $plan_ids = \array_values(\array_unique(\array_map('intval', $rate_plan_ids)));
        $dates = $this->normalize_stay_dates($stay);
        if ($dates instanceof AvailabilityResult) {
            return \array_fill_keys($type_ids, \array_fill_keys($plan_ids, $dates));
        }
        if ($stay->context->in_transaction) {
            $locked = \array_filter($type_ids, static fn(int $id): bool => $id > 0);
            \sort($locked);
            foreach ($locked as $type_id) {
                $this->availability->lock_accommodations_for_update($stay->property_id, $type_id);
            }
        }
        $plans = array();
        $rates = array();
        foreach ($plan_ids as $plan_id) {
            $plans[$plan_id] = $this->rate_plan_validator->validate(self::stay_on($stay, $stay->accommodation_type_id, $plan_id));
            if ($plans[$plan_id] instanceof RatePlan && array() !== $type_ids) {
                $rates[$plan_id] = $this->nightly_total->rates($stay->property_id, $plan_id, $type_ids, $dates);
            }
        }
        $results = array();
        foreach ($type_ids as $type_id) {
            $results[$type_id] = $this->check_type_on_plans(self::stay_on($stay, $type_id, 0), $dates, $plans, $rates);
        }
        return $results;
    }
    /**
     * One accommodation type on every checked rate plan.
     *
     * @param AvailabilityQuery                                                             $stay  Stay request for the type.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $dates Normalized dates.
     * @param array<int, RatePlan|AvailabilityResult>                                       $plans Validated plan, or why it cannot be booked, by plan id.
     * @param array<int, array<int, \AmeliaStay\Domain\RatePlan\Entity\NightlyRate>>        $rates Loaded nightly rates by plan id.
     *
     * @return array<int, AvailabilityResult>
     */
    private function check_type_on_plans(AvailabilityQuery $stay, array $dates, array $plans, array $rates): array
    {
        $accommodation = $this->require_active_accommodation_row($stay);
        if ($accommodation instanceof AvailabilityResult) {
            return \array_fill_keys(\array_keys($plans), $accommodation);
        }
        $sellable = \array_filter($plans, static fn($plan): bool => $plan instanceof RatePlan);
        if (array() === $sellable) {
            return $plans;
        }
        $gate = $this->stay_gate($stay, $accommodation, $dates);
        if ($gate instanceof AvailabilityResult) {
            return \array_replace($plans, \array_fill_keys(\array_keys($sellable), $gate));
        }
        $results = $plans;
        $restrictions = null;
        foreach ($sellable as $plan_id => $rate_plan) {
            $query = self::stay_on($stay, $stay->accommodation_type_id, $plan_id);
            $priced = $this->nightly_total->total_of($query, $dates, $gate['min_remaining'], $rates[$plan_id] ?? array());
            if ($priced instanceof AvailabilityResult) {
                $results[$plan_id] = $priced;
                continue;
            }
            $restrictions ??= $this->restrictions->find_for_stay_by_plan($stay->property_id, $stay->accommodation_type_id, \array_keys($sellable), $dates['check_in'], $dates['check_out']);
            $results[$plan_id] = $this->finish_with_restrictions($query, $rate_plan, $dates, $gate['min_remaining'], $priced, $restrictions[$plan_id] ?? array());
        }
        return $results;
    }
    /**
     * The same stay on another accommodation type and rate plan.
     *
     * @param AvailabilityQuery $stay                  Stay request.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int               $rate_plan_id          Rate plan id.
     */
    private static function stay_on(AvailabilityQuery $stay, int $accommodation_type_id, int $rate_plan_id): AvailabilityQuery
    {
        return new AvailabilityQuery($stay->property_id, $accommodation_type_id, $rate_plan_id, $stay->check_in, $stay->check_out, $stay->adults, $stay->children, $stay->context);
    }
    /**
     * Full path: rate plan, occupancy, inventory, nightly totals, restrictions.
     *
     * @param AvailabilityQuery                                                             $query Stay request.
     * @param array<string, mixed>                                                          $accommodation  Active accommodation type row.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay  Normalized dates.
     */
    private function run_full_priced_branch(AvailabilityQuery $query, array $accommodation, array $stay): AvailabilityResult
    {
        $rate_plan = $this->rate_plan_validator->validate($query);
        if ($rate_plan instanceof AvailabilityResult) {
            return $rate_plan;
        }
        $gate = $this->stay_gate($query, $accommodation, $stay);
        if ($gate instanceof AvailabilityResult) {
            return $gate;
        }
        $priced = $this->nightly_total->total($query, $stay, $gate['min_remaining']);
        if ($priced instanceof AvailabilityResult) {
            return $priced;
        }
        return $this->finish_with_restrictions($query, $rate_plan, $stay, $gate['min_remaining'], $priced, $this->restrictions->find_for_stay($query->property_id, $query->accommodation_type_id, $query->rate_plan_id, $stay['check_in'], $stay['check_out']));
    }
    /**
     * What does not depend on the rate plan: occupancy and inventory floor.
     *
     * @param AvailabilityQuery                                                             $query         Stay request.
     * @param array<string, mixed>                                                          $accommodation Active accommodation type row.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay          Normalized dates.
     *
     * @return AvailabilityResult|array{min_remaining: int}
     */
    private function stay_gate(AvailabilityQuery $query, array $accommodation, array $stay)
    {
        $occ = $this->occupancy_resolver->resolve_from_accommodation_row($accommodation, $query->adults, $query->children);
        if (null !== $occ) {
            return AvailabilityResult::create_unavailable(0, array($occ), AvailabilityReasons::INVALID_OCCUPANCY);
        }
        $buffer_nights_before = (int) ($accommodation['buffer_nights_before'] ?? 0);
        $buffer_nights_after = (int) ($accommodation['buffer_nights_after'] ?? 0);
        return $this->inventory_floor->floor($query, $stay, $buffer_nights_before, $buffer_nights_after);
    }
    /**
     * Normalize stay dates or return an invalid-dates result.
     *
     * @param AvailabilityQuery $query Stay request.
     *
     * @return AvailabilityResult|array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int}
     */
    private function normalize_stay_dates(AvailabilityQuery $query)
    {
        $check_in = $this->date_only_utc($query->check_in);
        $check_out = $this->date_only_utc($query->check_out);
        if ($check_in >= $check_out) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_DATES);
        }
        $nights = (int) $check_in->diff($check_out)->days;
        if ($nights < 1) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_DATES);
        }
        return array('check_in' => $check_in, 'check_out' => $check_out, 'nights' => $nights);
    }
    /**
     * Load active accommodation type row for the property or an error result.
     *
     * @param AvailabilityQuery $query Stay request.
     *
     * @return AvailabilityResult|array<string, mixed>
     */
    private function require_active_accommodation_row(AvailabilityQuery $query)
    {
        if ($query->accommodation_type_id < 1) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_ROOM_TYPE);
        }
        $accommodation_type = $this->accommodation_types->find_by_id(new EntityId($query->property_id), new EntityId($query->accommodation_type_id));
        if (null === $accommodation_type) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_ROOM_TYPE);
        }
        $rt_row = $accommodation_type->to_array();
        if (LifecycleStatus::Active()->value !== (string) ($rt_row['status'] ?? '')) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_ROOM_TYPE);
        }
        return $rt_row;
    }
    /**
     * Apply restriction evaluation and return a final availability result.
     *
     * @param AvailabilityQuery                                                             $query            Stay request.
     * @param RatePlan                                                                      $rate_plan        Plan metadata.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay             Normalized dates.
     * @param int                                                                           $min_remaining    Tightest-night inventory.
     * @param array{lines: array<int, NightlyRateAmount>, total: int}                       $priced           Nightly lines and their total in minor units.
     * @param array<int, \AmeliaStay\Domain\Restriction\Entity\Restriction>                 $restriction_rows Effective restrictions of the type and plan for the stay.
     */
    private function finish_with_restrictions(AvailabilityQuery $query, RatePlan $rate_plan, array $stay, int $min_remaining, array $priced, array $restriction_rows): AvailabilityResult
    {
        $check_in = $stay['check_in'];
        $check_out = $stay['check_out'];
        $nights = $stay['nights'];
        $min_advance_hours = $query->context->admin_booking ? 0 : $rate_plan->get_min_advance_hours();
        $violations = $this->evaluator->evaluate($restriction_rows, $check_in, $check_out, $nights, $this->clock_provider->now(), $min_advance_hours);
        if (array() !== $violations) {
            return AvailabilityResult::create_unavailable($min_remaining, $violations, $violations[0]->get_code());
        }
        return AvailabilityResult::create_available($min_remaining, $priced['lines'], $priced['total']);
    }
    /**
     * Per-day inventory for a window (no restriction evaluation).
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int|null          $rate_plan_id When set, plan must belong to the property and be active/public.
     * @param DateTimeImmutable $from         Range start (inclusive).
     * @param DateTimeImmutable $to           Range end (inclusive).
     */
    public function check_range(int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $from, DateTimeImmutable $to): DateAvailabilityMap
    {
        $builder = new \AmeliaStay\Domain\Availability\Service\RangeDayAvailabilityMapBuilder($this->availability, $this->rate_plans, $this->accommodation_types, $this->clock_provider);
        return $builder->build($property_id, $accommodation_type_id, $rate_plan_id, $from, $to);
    }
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
    public function checkout_options(int $property_id, ?int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $check_in, int $max_nights, ?array $accommodation_type_ids = null): array
    {
        $check_in_day = $this->date_only_utc($check_in);
        $combos = $this->checkout_scope_resolver->resolve_combinations($property_id, $accommodation_type_id, $rate_plan_id, $accommodation_type_ids);
        $date_keys = $this->checkout_scope_resolver->candidate_checkout_date_keys($check_in_day, $max_nights);
        if (array() === $combos) {
            return array('checkout_options' => $this->checkout_merger->all_dates_no_accommodations($date_keys));
        }
        return array('checkout_options' => $this->checkout_merger->merge_combo_results($combos, $date_keys, $property_id, $check_in_day, $max_nights));
    }
    /**
     * Inventory-only branch: occupancy, inventory floor, restrictions.
     *
     * @param AvailabilityQuery                                                             $query Stay request.
     * @param array<string, mixed>                                                          $accommodation  Active accommodation type row.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay  Normalized dates.
     */
    private function run_inventory_only_branch(AvailabilityQuery $query, array $accommodation, array $stay): AvailabilityResult
    {
        $occ = $this->occupancy_resolver->resolve_from_accommodation_row($accommodation, $query->adults, $query->children);
        if (null !== $occ) {
            return AvailabilityResult::create_unavailable(0, array($occ), AvailabilityReasons::INVALID_OCCUPANCY);
        }
        $buffer_nights_before = (int) ($accommodation['buffer_nights_before'] ?? 0);
        $buffer_nights_after = (int) ($accommodation['buffer_nights_after'] ?? 0);
        $inventory = $this->inventory_floor->floor($query, $stay, $buffer_nights_before, $buffer_nights_after);
        if ($inventory instanceof AvailabilityResult) {
            return $inventory;
        }
        return $this->inventory_only_finisher->finish($query, $stay, $inventory['min_remaining']);
    }
    /**
     * Normalize to UTC midnight.
     *
     * @param DateTimeImmutable $dt Instant.
     */
    private function date_only_utc(DateTimeImmutable $dt): DateTimeImmutable
    {
        return $dt->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0, 0);
    }
}
