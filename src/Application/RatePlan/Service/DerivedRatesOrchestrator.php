<?php

/**
 * Coordinates derived nightly rate writes after rate-plan mutations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\DerivedRateEngine;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Application-layer orchestrator: coordinates derived rate writes using Domain repositories.
 */
final class DerivedRatesOrchestrator
{
    /**
     * Nightly rate persistence.
     *
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $nightly_rates;
    /**
     * Rate plan persistence.
     *
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Pure derived amount engine.
     *
     * @var DerivedRateEngine
     */
    private DerivedRateEngine $engine;
    /**
     * Constructor.
     *
     * @param NightlyRateRepositoryInterface $nightly_rates Nightly rates.
     * @param RatePlanRepositoryInterface    $rate_plans    Rate plans.
     * @param DerivedRateEngine|null         $engine        Optional engine override.
     */
    public function __construct(NightlyRateRepositoryInterface $nightly_rates, RatePlanRepositoryInterface $rate_plans, ?DerivedRateEngine $engine = null)
    {
        $this->nightly_rates = $nightly_rates;
        $this->rate_plans = $rate_plans;
        $this->engine = null !== $engine ? $engine : new DerivedRateEngine();
    }
    /**
     * Sync a derived plan from its parent for the given inclusive date range.
     *
     * @param RatePlan  $plan        Derived rate plan.
     * @param int       $property_id Owning property id.
     * @param DateRange $range       Inclusive dates to sync.
     * @param int       $depth       Recursion depth (max 3 levels).
     *
     * @return array{rows: int, empty_parent: bool}
     */
    public function sync_derived_plan_for_range(RatePlan $plan, int $property_id, DateRange $range, int $depth = 0): array
    {
        if ($depth >= 3 || !$plan->is_derived()) {
            return array('rows' => 0, 'empty_parent' => \false);
        }
        $parent_id = $plan->get_parent_rate_plan_id();
        if (null === $parent_id) {
            return array('rows' => 0, 'empty_parent' => \true);
        }
        $parent_rates = $this->nightly_rates->find_for_plan_in_range(new EntityId($property_id), new EntityId($parent_id), $range, array());
        $plan_entity_id = $plan->get_id();
        if (null === $plan_entity_id) {
            return array('rows' => 0, 'empty_parent' => 0 === $parent_rates->count());
        }
        $derived_plan_id = new EntityId($plan_entity_id);
        $property_eid = new EntityId($property_id);
        if (0 === $parent_rates->count()) {
            $cleared = $this->nightly_rates->delete_non_override_for_plan_in_range($property_eid, $derived_plan_id, $range, array());
            return array('rows' => $cleared, 'empty_parent' => \true);
        }
        $this->nightly_rates->delete_non_override_for_plan_in_range($property_eid, $derived_plan_id, $range, array());
        $computed = $this->engine->compute_derived_rates($plan, $parent_rates);
        $rows = 0;
        if ($computed->count() > 0) {
            $rows = $this->nightly_rates->bulk_upsert($computed->all());
        }
        $this->sync_derived_children_after_upsert($plan, $property_id, $range, $depth, $rows);
        return array('rows' => $rows, 'empty_parent' => \false);
    }
    /**
     * Build a 365-night range from today (UTC) inclusive.
     */
    public static function range_next_365_days_utc(): DateRange
    {
        $start = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $start_day = $start->format('Y-m-d');
        $end_day = $start->modify('+364 days')->format('Y-m-d');
        return DateRange::from_strings($start_day, $end_day, 365);
    }
    /**
     * Recursively sync derived children after parent derived rows were written.
     *
     * @param RatePlan  $plan        Plan that was just synced.
     * @param int       $property_id Property id.
     * @param DateRange $range       Date span.
     * @param int       $depth       Current recursion depth.
     * @param int       $rows        Rows affected by the parent upsert.
     */
    private function sync_derived_children_after_upsert(RatePlan $plan, int $property_id, DateRange $range, int $depth, int $rows): void
    {
        if ($rows <= 0) {
            return;
        }
        $plan_id = $plan->get_id();
        if (null === $plan_id) {
            return;
        }
        $children = $this->rate_plans->find_by_parent_for_property(new EntityId($property_id), new EntityId($plan_id));
        foreach ($children as $child) {
            if ($child->is_derived()) {
                $this->sync_derived_plan_for_range($child, $property_id, $range, $depth + 1);
            }
        }
    }
}
