<?php

/**
 * Explicit override and nondestructive restore planning.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Port\PricingEditPlannerInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateCollection;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Parent availability is checked before replacing any persisted override.
 */
final class DerivedOverridePlanner implements PricingEditPlannerInterface
{
    /**
     * Plan one explicit target plus all unprotected descendants.
     *
     * @param array<string, mixed> $snapshot Sources.
     * @param array<string, mixed> $command Validated input.
     * @param string               $today Property-local today.
     * @return array<string, mixed>
     */
    public function plan(array $snapshot, array $command, string $today): array
    {
        $plan = \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::scope($snapshot, $command, $today);
        $plans = array_column($snapshot['plans'], null, 'id');
        if (!$plan->is_derived()) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('override_requires_derived_plan');
        }
        \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::resource($plans, (int) $plan->get_parent_rate_plan_id());
        \AmeliaStay\Domain\RatePlan\Service\RatePlanHierarchyValidator::assert_assignable_parent((int) $snapshot['property']['id'], $plan->get_id(), (int) $plan->get_parent_rate_plan_id(), static fn(int $id): ?RatePlan => isset($plans[$id]) ? RatePlan::reconstitute($plans[$id]) : null);
        $row = 'restore' === $command['action'] ? $this->restore($snapshot, $command, $plan) : $this->override($snapshot, $command, $plan);
        $planned = (new \AmeliaStay\Domain\RatePlan\Service\PricingRateCascade())->project($snapshot, array($row));
        $planned['explicit'] = \true;
        $metadata = $plan->to_api_array();
        $planned['calculation'] = array_intersect_key($metadata, array_flip(array('parent_rate_plan_id', 'derivation', 'dow_adjustment')));
        return $planned;
    }
    /**
     * Recompute immediately from the persisted parent effective nightly amount.
     *
     * @param array<string, mixed> $snapshot Sources.
     * @param array<string, mixed> $command Input.
     * @param RatePlan             $plan Derived plan.
     * @return array<string, mixed>
     */
    private function restore(array $snapshot, array $command, RatePlan $plan): array
    {
        foreach ($snapshot['rates'] as $row) {
            if ((int) $row['rate_plan_id'] === $plan->get_parent_rate_plan_id() && (int) $row['accommodation_type_id'] === $command['accommodation_type_ids'][0] && $row['date'] === $command['start_date']) {
                $computed = (new \AmeliaStay\Domain\RatePlan\Service\DerivedRateEngine())->compute_derived_rates($plan, new NightlyRateCollection(array(NightlyRate::create($row))));
                return $computed->all()[0]->to_array();
            }
        }
        \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('parent_rate_missing');
    }
    /**
     * A manual price uses the entered base amount and the child's current DOW.
     *
     * @param array<string, mixed> $snapshot Sources.
     * @param array<string, mixed> $command Input.
     * @param RatePlan             $plan Derived plan.
     * @return array<string, mixed>
     */
    private function override(array $snapshot, array $command, RatePlan $plan): array
    {
        $amount = Money::from_minor_units($command['amount_cents'], new CurrencyCode($snapshot['property']['base_currency']));
        $day = \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::range($command['start_date'], $command['end_date'])->start();
        $effective = $amount->multiply($plan->get_dow_multiplier(strtolower($day->format('l'))));
        if ($effective->amount_cents() < ($plan->get_cost_floor_cents() ?? 0)) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('cost_floor');
        }
        return NightlyRate::create(array('property_id' => (int) $snapshot['property']['id'], 'rate_plan_id' => $plan->get_id(), 'accommodation_type_id' => $command['accommodation_type_ids'][0], 'date' => $command['start_date'], 'amount_cents' => $amount->amount_cents(), 'amount_adjusted_cents' => $effective->amount_cents(), 'currency' => $snapshot['property']['base_currency'], 'is_override' => \true))->to_array();
    }
}
