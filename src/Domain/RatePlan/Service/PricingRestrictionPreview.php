<?php

/**
 * Effective restriction preview for the selected rate plan.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Restriction\Service\EffectiveRestrictionResolver;
/**
 * Shows the booking result without treating inherited rules as persisted writes.
 */
final class PricingRestrictionPreview
{
    /**
     * Compare effective rules on every edited accommodation/date for the selected plan.
     *
     * @param array<string, mixed>             $before Original snapshot.
     * @param array<string, mixed>             $after Projected snapshot.
     * @param array<int, array<string, mixed>> $targets Direct rule writes.
     * @param int                              $plan_id Selected plan.
     * @return array<int, array<string, mixed>> Effective before/after values.
     */
    public static function between(array $before, array $after, array $targets, int $plan_id): array
    {
        $old = self::by_type($before['restrictions']);
        $new = self::by_type($after['restrictions']);
        $resolver = new EffectiveRestrictionResolver();
        $result = array();
        foreach (self::by_type($targets) as $type_id => $rows) {
            $first = $resolver->resolve($old[$type_id] ?? array(), $before['plans'], $type_id, $plan_id);
            $last = $resolver->resolve($new[$type_id] ?? array(), $after['plans'], $type_id, $plan_id);
            foreach (array_unique(array_column($rows, 'stay_date')) as $date) {
                $result[] = array('kind' => 'restrictions', 'rate_plan_id' => $plan_id, 'accommodation_type_id' => $type_id, 'stay_date' => $date, 'currency' => $after['property']['base_currency'], 'before' => array_intersect_key($first[$date] ?? \AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::DEFAULTS, \AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::DEFAULTS), 'after' => array_intersect_key($last[$date] ?? \AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::DEFAULTS, \AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::DEFAULTS));
            }
        }
        return $result;
    }
    /**
     * Index once so each accommodation only resolves its own rows.
     *
     * @param array<int, array<string, mixed>> $rows Rule rows.
     * @return array<int, array<int, array<string, mixed>>> Rows grouped by accommodation type.
     */
    private static function by_type(array $rows): array
    {
        $result = array();
        foreach ($rows as $row) {
            $result[(int) $row['accommodation_type_id']][] = $row;
        }
        return $result;
    }
}
