<?php

/**
 * Initial nightly coverage, independent from a plan's lifetime.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

/** Validates bounded input and builds shared bulk-pricing commands. */
final class RatePlanCoverage
{
    /** Most accommodation types priced in one save; the plan's editor adds prices for more. */
    public const MAX_PRICES = 50;
    /**
     * Normalize a coverage draft without changing blank prices to zero.
     *
     * @param array<string, mixed> $input Coverage input.
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        $range = \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::range($input['from'] ?? null, $input['through'] ?? null);
        $rows = $input['prices'] ?? null;
        $arrayIsListFunction = function (array $array): bool {
            if (function_exists('array_is_list')) {
                return array_is_list($array);
            }
            if ($array === []) {
                return \true;
            }
            $current_key = 0;
            foreach ($array as $key => $noop) {
                if ($key !== $current_key) {
                    return \false;
                }
                ++$current_key;
            }
            return \true;
        };
        if (!is_array($rows) || !$arrayIsListFunction($rows) || count($rows) < 1) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_scope');
        }
        if (count($rows) > self::MAX_PRICES) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('too_many_prices');
        }
        $prices = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_scope');
            }
            $type_id = \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::integer($row['accommodation_type_id'] ?? null);
            if (isset($prices[$type_id])) {
                \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_scope');
            }
            $prices[$type_id] = array('accommodation_type_id' => $type_id, 'amount_cents' => null === ($row['amount_cents'] ?? null) ? null : \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::integer($row['amount_cents']));
        }
        ksort($prices);
        return array('from' => $range->start()->format('Y-m-d'), 'through' => $range->end()->format('Y-m-d'), 'prices' => array_values($prices));
    }
    /**
     * Each accommodation's command reuses the calendar planner.
     *
     * @param int                  $plan_id Plan identifier.
     * @param array<string, mixed> $coverage Normalized input.
     * @return list<array<string, mixed>>
     */
    public static function commands(int $plan_id, array $coverage): array
    {
        return array_map(static fn(array $row): array => array('action' => 'coverage', 'rate_plan_id' => $plan_id, 'accommodation_type_ids' => array($row['accommodation_type_id']), 'start_date' => $coverage['from'], 'end_date' => $coverage['through'], 'amount_cents' => $row['amount_cents'], 'restriction_scope' => 'plan', 'restrictions' => \AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::normalize(array())), $coverage['prices']);
    }
}
