<?php

/**
 * Calendar pricing projection from persisted data.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\Restriction\Service\EffectiveRestrictionResolver;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/**
 * Preserves persisted prices rather than recalculating rates on reads.
 */
final class RateCalendarProjector
{
    /**
     * Build dense selected type/date/plan cells, including missing prices.
     *
     * @param array<string, mixed> $snapshot Source snapshot.
     * @param DateRange            $range Inclusive dates.
     * @param string               $today Property-local today.
     * @param int[]                $type_ids Selected types.
     * @param int[]                $plan_ids Selected plans.
     * @return array<int, array<string, mixed>>
     */
    public function cells(array $snapshot, DateRange $range, string $today, array $type_ids, array $plan_ids): array
    {
        $rates = array();
        foreach ($snapshot['rates'] as $row) {
            $rates[$row['accommodation_type_id']][$row['rate_plan_id']][$row['date']] = $row;
        }
        $restrictions = array();
        foreach ($snapshot['restrictions'] as $row) {
            $restrictions[$row['accommodation_type_id']][] = $row;
        }
        $plans = array_column($snapshot['plans'], null, 'id');
        $result = array();
        $resolver = new EffectiveRestrictionResolver();
        foreach ($type_ids as $type_id) {
            foreach ($plan_ids as $plan_id) {
                $plan = RatePlan::reconstitute($plans[$plan_id]);
                $rules = $resolver->resolve($restrictions[$type_id] ?? array(), $snapshot['plans'], $type_id, $plan_id);
                foreach ($range->each_day() as $day) {
                    $date = $day->format('Y-m-d');
                    $result[] = array_merge(array('accommodation_type_id' => $type_id, 'date' => $date, 'editable' => $date >= $today), $this->price($plan, $rates[$type_id][$plan_id][$date] ?? null, strtolower($day->format('l'))), array('restrictions' => $rules[$date] ?? EffectiveRestrictionResolver::empty_rules()));
                }
            }
        }
        return $result;
    }
    /**
     * Present explicit source metadata alongside persisted amounts.
     *
     * @param RatePlan                  $plan Rate plan.
     * @param array<string, mixed>|null $row Persisted rate.
     * @param string                    $weekday Day name.
     * @return array<string, mixed>
     */
    private function price(RatePlan $plan, ?array $row, string $weekday): array
    {
        $override = !empty($row['is_override']);
        return array('rate_plan_id' => $plan->get_id(), 'amount_cents' => null === $row ? null : (int) $row['amount_cents'], 'amount_adjusted_cents' => null === $row ? null : (int) $row['amount_adjusted_cents'], 'is_override' => $override, 'source' => null === $row ? 'missing' : ($override ? 'override' : ($plan->is_derived() ? 'derived' : 'base')), 'parent_rate_plan_id' => $plan->get_parent_rate_plan_id(), 'derivation_type' => $plan->get_derivation_type(), 'derivation_factor' => $plan->get_derivation_percentage_factor(), 'derivation_delta_cents' => $plan->get_derivation_fixed_delta_cents(), 'cost_floor_cents' => $plan->get_cost_floor_cents(), 'current_dow_multiplier' => $plan->get_dow_multiplier($weekday));
    }
}
