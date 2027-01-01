<?php

/**
 * Per-day arrival and departure closures from the restriction rules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\StayDateClosures;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\Service\EffectiveRestrictionResolver;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Decides, for each accommodation type and day, whether any stay can start or end there.
 *
 * A public rate plan lets a stay start on a day when its effective rules have no closed-to-arrival
 * and no stop-sell on that day, its minimum advance allows the day, and it has a nightly rate for
 * the type on every night of its minimum stay from that day (AMST-38 PR 17: a stay past the last
 * rate cannot be booked). It lets a stay end on a day without closed-to-departure. A type is closed
 * only when every public plan is closed, as checkout options merge plans. For each open arrival it
 * also keeps the shortest minimum stay among the plans that open it, so the calendar can close an
 * arrival whose minimum stay runs into a sold-out night (AMST-38 PR 15). Maximum stay is not part
 * of this answer.
 */
final class StayDateClosureResolver
{
    /**
     * @var EffectiveRestrictionResolver
     */
    private EffectiveRestrictionResolver $effective;
    /**
     * @var RestrictionEvaluator
     */
    private RestrictionEvaluator $evaluator;
    /**
     * Constructor.
     *
     * @param EffectiveRestrictionResolver $effective Merges type-wide, plan and inherited rules.
     * @param RestrictionEvaluator         $evaluator Minimum-advance rule shared with the booking path.
     */
    public function __construct(EffectiveRestrictionResolver $effective, RestrictionEvaluator $evaluator)
    {
        $this->effective = $effective;
        $this->evaluator = $evaluator;
    }
    /**
     * Resolve closures for the given types and days.
     *
     * @param Restriction[]                                $restrictions Rows of the property covering the days.
     * @param RatePlan[]                                   $plans        Every non-deleted rate plan of the property.
     * @param int[]                                        $type_ids     In-scope accommodation types.
     * @param array<int, array<string, array<int, mixed>>> $rate_grid    Nightly rates as [type id][Y-m-d][plan id], read through the last
     *                                                                   night of the longest minimum stay from the last day.
     * @param DateTimeImmutable[]                          $dates        Days to resolve (date-only UTC).
     * @param DateTimeImmutable                            $now          Current instant.
     */
    public function resolve(array $restrictions, array $plans, array $type_ids, array $rate_grid, array $dates, DateTimeImmutable $now): StayDateClosures
    {
        $advance = $this->advance_allowed($plans, $dates, $now);
        if (array() === $advance) {
            return StayDateClosures::all_closed();
        }
        $plan_rows = $this->plan_rows($plans);
        $rows = $this->rows_by_type($restrictions);
        $arrival = array();
        $nights = array();
        $departure = array();
        foreach ($type_ids as $type_id) {
            $type_id = (int) $type_id;
            foreach ($advance as $plan_id => $allowed) {
                $rules = $this->effective->resolve($rows[$type_id] ?? array(), $plan_rows, $type_id, $plan_id);
                foreach ($allowed as $date => $in_advance) {
                    $rule = $rules[$date] ?? EffectiveRestrictionResolver::empty_rules();
                    $stay = self::minimum_nights($rule);
                    if ($in_advance && $this->arrival_allowed($rule) && self::priced($rate_grid[$type_id] ?? array(), $plan_id, (string) $date, $stay)) {
                        $arrival[$type_id][$date] = \true;
                        $nights[$type_id][$date] = \min($nights[$type_id][$date] ?? \PHP_INT_MAX, $stay);
                    }
                    if (empty($rule['ctd'])) {
                        $departure[$type_id][$date] = \true;
                    }
                }
            }
        }
        return new StayDateClosures($arrival, $departure, $nights);
    }
    /**
     * Nights a stay starting under these rules lasts at least.
     *
     * @param array<string, mixed> $rule Effective rules of one type, plan and day.
     */
    private static function minimum_nights(array $rule): int
    {
        return \max(1, (int) ($rule['min_los'] ?? 1));
    }
    /**
     * Whether the plan has a nightly rate for the type on each of the nights from the day on.
     *
     * @param array<string, array<int, mixed>> $type_rates Nightly rates of one type as [Y-m-d][plan id].
     * @param int                              $plan_id    Rate plan id.
     * @param string                           $date       First night (Y-m-d).
     * @param int                              $nights     Number of nights.
     */
    private static function priced(array $type_rates, int $plan_id, string $date, int $nights): bool
    {
        $night = new DateTimeImmutable($date, new DateTimeZone('UTC'));
        for ($i = 0; $i < $nights; $i++) {
            if (!isset($type_rates[$night->format('Y-m-d')][$plan_id])) {
                return \false;
            }
            $night = $night->modify('+1 day');
        }
        return \true;
    }
    /**
     * Whether the effective rules of a day let a stay start on it.
     *
     * @param array<string, mixed> $rule Effective rules of one type, plan and day.
     */
    private function arrival_allowed(array $rule): bool
    {
        return empty($rule['cta']) && empty($rule['stop_sell']);
    }
    /**
     * Per public plan and day, whether the plan's minimum advance still allows an arrival.
     *
     * @param RatePlan[]          $plans Rate plans of the property.
     * @param DateTimeImmutable[] $dates Days to resolve.
     * @param DateTimeImmutable   $now   Current instant.
     *
     * @return array<int, array<string, bool>> Keyed by public plan id, then Y-m-d.
     */
    private function advance_allowed(array $plans, array $dates, DateTimeImmutable $now): array
    {
        $one_night = new DateInterval('P1D');
        $allowed = array();
        foreach ($plans as $plan) {
            $plan_id = $plan->get_id();
            if (null === $plan_id || !$plan->is_eligible_for_public_booking()) {
                continue;
            }
            $allowed[$plan_id] = array();
            foreach ($dates as $date) {
                $allowed[$plan_id][$date->format('Y-m-d')] = array() === $this->evaluator->evaluate(array(), $date, $date->add($one_night), 1, $now, $plan->get_min_advance_hours());
            }
        }
        return $allowed;
    }
    /**
     * Plan rows the effective resolver walks for stop-sell inheritance.
     *
     * @param RatePlan[] $plans Rate plans of the property.
     *
     * @return array<int, array<string, mixed>>
     */
    private function plan_rows(array $plans): array
    {
        $rows = array();
        foreach ($plans as $plan) {
            if (null === $plan->get_id()) {
                continue;
            }
            $rows[] = array('id' => $plan->get_id(), 'parent_rate_plan_id' => $plan->get_parent_rate_plan_id(), 'cascade_stop_sell' => $plan->is_cascade_stop_sell(), 'status' => $plan->get_status());
        }
        return $rows;
    }
    /**
     * Restriction rows in the effective resolver's shape, grouped by accommodation type.
     *
     * @param Restriction[] $restrictions Rows of the property.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function rows_by_type(array $restrictions): array
    {
        $rows = array();
        foreach ($restrictions as $restriction) {
            $rows[$restriction->get_accommodation_type_id()][] = array('accommodation_type_id' => $restriction->get_accommodation_type_id(), 'rate_plan_id' => $restriction->get_rate_plan_id(), 'stay_date' => $restriction->get_stay_date()->format('Y-m-d'), 'min_los' => $restriction->get_min_los(), 'max_los' => $restriction->get_max_los(), 'cta' => $restriction->is_cta(), 'ctd' => $restriction->is_ctd(), 'stop_sell' => $restriction->is_stop_sell());
        }
        return $rows;
    }
}
