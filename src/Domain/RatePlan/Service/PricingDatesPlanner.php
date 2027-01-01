<?php

/**
 * Price and availability rule projections for chosen dates.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use AmeliaStay\Domain\RatePlan\Port\PricingEditPlannerInterface;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
/**
 * One property, one rate plan, every date of the command's range for its accommodation types.
 *
 * The rate calendar and the rate plan editor both use it, each with the dates and types it was given.
 */
final class PricingDatesPlanner implements PricingEditPlannerInterface
{
    /**
     * Calculate prices, protected derived branches and field-level rules for every date of the range.
     *
     * @param array<string, mixed> $snapshot Sources.
     * @param array<string, mixed> $command Normalized command.
     * @param string               $today Property-local today.
     * @return array<string, mixed>
     */
    public function plan(array $snapshot, array $command, string $today): array
    {
        $dates = array();
        foreach (\AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::range($command['start_date'], $command['end_date'])->each_day() as $day) {
            $dates[] = $day->format('Y-m-d');
        }
        return $this->plan_dates($snapshot, $command, $today, $dates);
    }
    /**
     * Calculate prices, protected derived branches and field-level rules for the given dates.
     *
     * @param array<string, mixed> $snapshot Sources.
     * @param array<string, mixed> $command Normalized command.
     * @param string               $today Property-local today.
     * @param string[]             $dates Dates within the command's range.
     * @return array<string, mixed>
     */
    public function plan_dates(array $snapshot, array $command, string $today, array $dates): array
    {
        $plan = \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::scope($snapshot, $command, $today);
        if (array() === $dates) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('empty_selection');
        }
        $direct = $this->rates($snapshot, $command, $plan, $dates);
        $planned = (new \AmeliaStay\Domain\RatePlan\Service\PricingRateCascade())->project($snapshot, $direct);
        $planned['restrictions'] = (new \AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPlanner())->plan($snapshot, $command, $dates);
        if (count($planned['rates']) + count($planned['restrictions']) > 50000) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('scope_too_large');
        }
        $planned['calculation'] = array_intersect_key($plan->to_api_array(), array_flip(array('parent_rate_plan_id', 'derivation', 'dow_adjustment')));
        $planned['selected_cells'] = count($dates) * count($command['accommodation_type_ids']);
        $planned['selected_dates'] = $dates;
        return $planned;
    }
    /**
     * Set base amounts; a missing amount means keep every price.
     *
     * @param array<string, mixed> $snapshot Sources.
     * @param array<string, mixed> $command Command.
     * @param RatePlan             $plan Selected plan.
     * @param string[]             $dates Dates.
     * @return array<int, array<string, mixed>>
     */
    private function rates(array $snapshot, array $command, RatePlan $plan, array $dates): array
    {
        if (null === $command['amount_cents']) {
            return array();
        }
        if ($plan->is_derived()) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('explicit_override_required');
        }
        $amount = Money::from_minor_units($command['amount_cents'], new CurrencyCode($snapshot['property']['base_currency']));
        $rows = array();
        foreach ($command['accommodation_type_ids'] as $type_id) {
            foreach ($dates as $date) {
                $day = new \DateTimeImmutable($date);
                $rows[] = NightlyRate::create(array('property_id' => (int) $snapshot['property']['id'], 'rate_plan_id' => $plan->get_id(), 'accommodation_type_id' => $type_id, 'date' => $date, 'amount_cents' => $amount->amount_cents(), 'amount_adjusted_cents' => $amount->multiply($plan->get_dow_multiplier(strtolower($day->format('l'))))->amount_cents(), 'currency' => $amount->currency()->value(), 'is_override' => \false))->to_array();
            }
        }
        return $rows;
    }
}
