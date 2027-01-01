<?php

/**
 * Read-only derived rule previews using the production domain calculator.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\DerivedRateEngine;
use AmeliaStay\Domain\RatePlan\Service\PricingEditValidation;
use AmeliaStay\Domain\RatePlan\Service\RatePlanHierarchyValidator;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStay\Domain\Shared\ValueObject\MajorUnitMoneyMath;
/** No temporary plan or rate is persisted to obtain a calculation. */
final class RatePlanDraftPreview
{
    /**
     * @var PricingSnapshotRepositoryInterface
     */
    private PricingSnapshotRepositoryInterface $sources;
    /**
     * Constructor.
     *
     * @param PricingSnapshotRepositoryInterface $sources Pricing sources.
     */
    public function __construct(PricingSnapshotRepositoryInterface $sources)
    {
        $this->sources = $sources;
    }
    /**
     * Preview all parent-backed accommodation nights in a bounded range.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $payload Normalized plan configuration.
     * @param array<string, mixed> $input Dates and optional edited ID.
     * @return array<string, mixed>
     */
    public function preview(int $property_id, array $payload, array $input): array
    {
        $range = PricingEditValidation::range($input['from'] ?? null, $input['through'] ?? null);
        if (iterator_count($range->each_day()) > 14) {
            PricingEditValidation::fail('preview_too_long');
        }
        $snapshot = $this->sources->read($property_id, $range);
        $payload['property_id'] = $property_id;
        $plan = RatePlan::create($payload);
        $plans = array_column($snapshot['plans'], null, 'id');
        $identifier = isset($input['id']) ? PricingEditValidation::integer($input['id']) : null;
        if (null !== $identifier) {
            PricingEditValidation::resource($plans, $identifier);
        }
        $parent_id = $plan->get_parent_rate_plan_id();
        if (null === $parent_id) {
            PricingEditValidation::fail('invalid_scope');
        }
        RatePlanHierarchyValidator::assert_assignable_parent($property_id, $identifier, $parent_id, static fn(int $id): ?RatePlan => isset($plans[$id]) ? RatePlan::reconstitute($plans[$id]) : null);
        $currency = new CurrencyCode($snapshot['property']['base_currency']);
        $rows = array();
        foreach ($snapshot['rates'] as $row) {
            if ((int) $row['rate_plan_id'] === $parent_id) {
                $rows[] = $this->calculate($plan, $currency, $row);
            }
        }
        return array('currency' => $currency->value(), 'from' => $input['from'], 'through' => $input['through'], 'cells' => $rows);
    }
    /**
     * Parent effective amount already includes its weekday adjustment.
     *
     * @param RatePlan             $plan Draft rule.
     * @param CurrencyCode         $currency Property currency.
     * @param array<string, mixed> $row Parent nightly row.
     * @return array<string, mixed>
     */
    private function calculate(RatePlan $plan, CurrencyCode $currency, array $row): array
    {
        $parent = Money::from_minor_units((int) $row['amount_adjusted_cents'], $currency);
        $engine = new DerivedRateEngine();
        $amount = $engine->compute_derived_amount($plan, $parent);
        $unprotected = RatePlan::create($plan->to_array());
        $unprotected->apply_update(array('cost_floor' => null));
        $raw = $engine->compute_derived_amount($unprotected, $parent);
        $floor_applied = $amount->amount_cents() > $raw->amount_cents();
        $day = strtolower((new \DateTimeImmutable($row['date']))->format('l'));
        $amount = MajorUnitMoneyMath::multiply_major_rounded($amount, $plan->get_dow_multiplier($day));
        $floor = $plan->get_cost_floor_cents();
        if (null !== $floor) {
            $floor_applied = $floor_applied || $amount->amount_cents() < $floor;
            $amount = MajorUnitMoneyMath::max_of($amount, Money::from_minor_units($floor, $currency));
        }
        return array('accommodation_type_id' => (int) $row['accommodation_type_id'], 'date' => $row['date'], 'parent_amount_cents' => $parent->amount_cents(), 'amount_cents' => $amount->amount_cents(), 'floor_applied' => $floor_applied);
    }
}
