<?php

/**
 * Pricing preview response construction.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Shared before/after representation for previews, commits and history.
 */
final class PricingProjection
{
    /**
     * Apply in-memory planned rows to a copy and compare actual values.
     *
     * @param array<string, mixed> $snapshot Original source snapshot.
     * @param array<string, mixed> $planned Planned rate and restriction rows.
     * @return array<string, mixed>
     */
    public static function apply(array $snapshot, array $planned): array
    {
        $rates = array();
        foreach ($snapshot['rates'] as $row) {
            $rates[\AmeliaStay\Domain\RatePlan\Service\PricingRateCascade::key($row)] = $row;
        }
        foreach ($planned['rates'] as $row) {
            $rates[\AmeliaStay\Domain\RatePlan\Service\PricingRateCascade::key($row)] = $row;
        }
        $snapshot['rates'] = array_values($rates);
        $rules = array();
        foreach ($snapshot['restrictions'] as $row) {
            $rules[\AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPlanner::key($row)] = $row;
        }
        foreach ($planned['restrictions'] ?? array() as $row) {
            $rules[\AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPlanner::key($row)] = $row;
        }
        $snapshot['restrictions'] = array_values($rules);
        return $snapshot;
    }
}
