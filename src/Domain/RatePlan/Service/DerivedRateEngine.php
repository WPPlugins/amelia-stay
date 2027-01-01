<?php

/**
 * Computes derived nightly amounts from parent rates.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateCollection;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\MajorUnitMoneyMath;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Pure domain service.
 */
final class DerivedRateEngine
{
    /**
     * Compute derived amount after derivation rule and cost floor, before derived DOW.
     *
     * @param RatePlan $derived_plan           Derived rate plan (must be {@see RatePlan::is_derived()}).
     * @param Money    $parent_amount_adjusted Parent night's amount after parent DOW.
     *
     * @return Money
     *
     * @throws PricingException When plan is not derived or currency mismatch.
     */
    public function compute_derived_amount(RatePlan $derived_plan, Money $parent_amount_adjusted): Money
    {
        if (!$derived_plan->is_derived()) {
            throw new PricingException('compute_derived_amount requires a derived rate plan.', 'ameliastay_rate_plan_invalid_derivation', 422, array());
        }
        $type = $derived_plan->get_derivation_type();
        if (null === $type) {
            throw new PricingException('Derived rate plan is missing derivation rules.', 'ameliastay_rate_plan_invalid_derivation', 422, array());
        }
        $currency = $parent_amount_adjusted->currency();
        if (\AmeliaStay\Domain\RatePlan\Service\RatePlanValidation::DERIVATION_PERCENTAGE === $type) {
            $factor = $derived_plan->get_derivation_percentage_factor();
            if (null === $factor) {
                throw new PricingException('Derived rate plan is missing derivation rules.', 'ameliastay_rate_plan_invalid_derivation', 422, array());
            }
            $mid = MajorUnitMoneyMath::multiply_major_rounded($parent_amount_adjusted, $factor);
        } else {
            $delta = $derived_plan->get_derivation_fixed_delta_cents();
            if (null === $delta) {
                throw new PricingException('Derived rate plan is missing derivation rules.', 'ameliastay_rate_plan_invalid_derivation', 422, array());
            }
            $mid = Money::from_minor_units_allow_negative($parent_amount_adjusted->amount_cents() + $delta, $currency);
        }
        $floor_cents = $derived_plan->get_cost_floor_cents();
        if (null !== $floor_cents) {
            $floor_money = Money::from_minor_units($floor_cents, $currency);
            $mid = MajorUnitMoneyMath::max_of($mid, $floor_money);
        }
        return $mid;
    }
    /**
     * Build derived nightly rows for the same dates/accommodations as the parent collection.
     *
     * @param RatePlan              $derived_plan Derived plan (must have an id).
     * @param NightlyRateCollection $parent_rates Parent nightly rates.
     *
     * @return NightlyRateCollection
     *
     * @throws PricingException When derived plan id is missing or a parent date is invalid.
     */
    public function compute_derived_rates(RatePlan $derived_plan, NightlyRateCollection $parent_rates): NightlyRateCollection
    {
        $derived_id = $derived_plan->get_id();
        if (null === $derived_id || $derived_id < 1) {
            throw new PricingException('Derived rate plan must be persisted before computing nightly rates.', 'ameliastay_rate_plan_invalid_derivation', 422, array());
        }
        $built = array();
        foreach ($parent_rates as $parent_row) {
            $row = $parent_row->to_array();
            $currency = new CurrencyCode((string) $row['currency']);
            $parent_adj = Money::from_minor_units((int) $row['amount_adjusted_cents'], $currency);
            $mid = $this->compute_derived_amount($derived_plan, $parent_adj);
            $day_name = self::day_name_from_date((string) $row['date']);
            $multiplier = $derived_plan->get_dow_multiplier($day_name);
            $adjusted = MajorUnitMoneyMath::multiply_major_rounded($mid, $multiplier);
            $floor_cents = $derived_plan->get_cost_floor_cents();
            if (null !== $floor_cents) {
                $floor_money = Money::from_minor_units($floor_cents, $currency);
                $adjusted = MajorUnitMoneyMath::max_of($adjusted, $floor_money);
            }
            $built[] = NightlyRate::create(array('property_id' => (int) $row['property_id'], 'rate_plan_id' => $derived_id, 'accommodation_type_id' => (int) $row['accommodation_type_id'], 'date' => (string) $row['date'], 'amount_cents' => $mid->amount_cents(), 'amount_adjusted_cents' => $adjusted->amount_cents(), 'currency' => $currency->value(), 'is_override' => \false));
        }
        return new NightlyRateCollection($built);
    }
    /**
     * Lowercase English day name for DOW multiplier lookup.
     *
     * @param string $ymd Date as Y-m-d.
     *
     * @throws PricingException When the date is not parseable.
     */
    private static function day_name_from_date(string $ymd): string
    {
        $ts = \strtotime($ymd . ' 12:00:00 UTC');
        if (\false === $ts) {
            throw new PricingException(\sprintf('Invalid date for DOW lookup: %s', \esc_html($ymd)), 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'date'));
        }
        return \strtolower(\gmdate('l', $ts));
    }
}
