<?php

/**
 * Length-of-stay compatibility across shared and plan-specific rules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Restriction\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Validates all plans on one property, accommodation type and date.
 */
final class RestrictionLosValidator
{
    /**
     * Shared limits combine with each plan independently; plans do not constrain siblings.
     *
     * @param array<int|string, array<string, mixed>> $rows Final rows on the same type/date.
     * @param array<int, array<string, mixed>>        $plans Property plans.
     * @return bool Whether every effective minimum fits its effective maximum.
     */
    public static function valid(array $rows, array $plans = array()): bool
    {
        $scopes = array();
        $resolver = new \AmeliaStay\Domain\Restriction\Service\EffectiveRestrictionResolver();
        foreach ($rows as $row) {
            $scopes[(int) $row['rate_plan_id']] = $row;
        }
        $plans = array_column($plans, null, 'id');
        $plan_ids = array_unique(array_merge(array_keys($scopes), array_keys($plans)));
        foreach ($plan_ids as $plan_id) {
            $rules = $resolver->resolve_day($scopes, new \AmeliaStay\Domain\Restriction\Service\RestrictionChain($plans, (int) $plan_id));
            if (($rules['min_los'] ?? 0) > ($rules['max_los'] ?? 255)) {
                return \false;
            }
        }
        return \true;
    }
}
