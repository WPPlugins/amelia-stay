<?php

/**
 * Scope-preserving restriction projections.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Restriction\Service\RestrictionLosValidator;
/**
 * Each scope is preserved and combined LOS limits are validated before writes.
 */
final class PricingRestrictionPlanner
{
    /**
     * Plan direct rules on selected type/date pairs.
     *
     * @param array<string, mixed> $snapshot Property snapshot.
     * @param array<string, mixed> $command Normalized command.
     * @param string[]             $dates Selected dates.
     * @return array<int, array<string, mixed>>
     */
    public function plan(array $snapshot, array $command, array $dates): array
    {
        if (!\AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::changes($command['restrictions'])) {
            return array();
        }
        $indexed = array();
        foreach ($snapshot['restrictions'] as $row) {
            $indexed[$row['accommodation_type_id'] . ':' . $row['stay_date']][self::key($row)] = $row;
        }
        $plan_id = 'type' === $command['restriction_scope'] ? null : $command['rate_plan_id'];
        $planned = array();
        foreach ($command['accommodation_type_ids'] as $type_id) {
            foreach ($dates as $date) {
                $rows = $indexed[$type_id . ':' . $date] ?? array();
                $current = $this->target($rows, $plan_id);
                $row = $current ?? array_merge(\AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::DEFAULTS, array('property_id' => (int) $snapshot['property']['id'], 'rate_plan_id' => $plan_id, 'accommodation_type_id' => $type_id, 'stay_date' => $date));
                $next = \AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch::apply($row, $command['restrictions']);
                if ($next !== $row) {
                    $rows[self::key($next)] = $next;
                    if (!RestrictionLosValidator::valid($rows, $snapshot['plans'])) {
                        \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('effective_los_conflict');
                    }
                    $planned[] = $next;
                }
            }
        }
        return $planned;
    }
    /**
     * Find only the requested scope, leaving all other scopes intact.
     *
     * @param array<string, array<string, mixed>> $rows All rules on a type/date pair.
     * @param int|null                            $plan_id Intended exact scope.
     * @return array<string, mixed>|null
     */
    private function target(array $rows, ?int $plan_id): ?array
    {
        $target = null;
        foreach ($rows as $row) {
            $row_plan = null === $row['rate_plan_id'] ? null : (int) $row['rate_plan_id'];
            if ($row_plan === $plan_id) {
                $target = $row;
            }
        }
        return $target;
    }
    /**
     * Stable direct rule identity, including type-wide scope.
     *
     * @param array<string, mixed> $row Rule row.
     * @return string
     */
    public static function key(array $row): string
    {
        return ($row['rate_plan_id'] ?? 'all') . ':' . $row['accommodation_type_id'] . ':' . $row['stay_date'];
    }
}
