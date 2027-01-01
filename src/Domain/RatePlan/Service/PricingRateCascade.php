<?php

/**
 * Preview derived effects using the existing derived-rate engine.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateCollection;
/**
 * Computes in memory and preserves manual override branches.
 */
final class PricingRateCascade
{
    /**
     * Current property plan graph.
     *
     * @var array<int, RatePlan>
     */
    private array $plans = array();
    /**
     * Already validated nodes.
     *
     * @var array<int, bool>
     */
    private array $validated = array();
    /**
     * Propagate selected type/date rows, never a continuous enclosing range.
     *
     * @param array<string, mixed>             $snapshot Current snapshot.
     * @param array<int, array<string, mixed>> $direct Direct target rows.
     * @return array{rates: array, skipped: array}
     */
    public function project(array $snapshot, array $direct): array
    {
        $stored = array();
        foreach ($snapshot['rates'] as $row) {
            $stored[self::key($row)] = $row;
        }
        $children = array();
        $this->plans = array();
        $this->validated = array();
        foreach ($snapshot['plans'] as $row) {
            $this->plans[(int) $row['id']] = RatePlan::reconstitute($row);
            if (!empty($row['parent_rate_plan_id']) && 'deleted' !== $row['status']) {
                $children[(int) $row['parent_rate_plan_id']][] = $this->plans[(int) $row['id']];
            }
        }
        $result = array();
        $skipped = array();
        foreach ($direct as $row) {
            $this->walk($row, $children, $stored, array(), $result, $skipped);
        }
        return array('rates' => array_values($result), 'skipped' => array_values($skipped));
    }
    /**
     * Recursively compute one date/type branch with hierarchy protection.
     *
     * @param array<string, mixed>                $row New parent row.
     * @param array<int, RatePlan[]>              $children Child plans.
     * @param array<string, array<string, mixed>> $stored Persisted rows.
     * @param int[]                               $visited Ancestor IDs.
     * @param array<string, array<string, mixed>> $result Planned rows.
     * @param array<string, array<string, mixed>> $skipped Protected rows.
     */
    private function walk(array $row, array $children, array $stored, array $visited, array &$result, array &$skipped): void
    {
        $plan_id = (int) $row['rate_plan_id'];
        if (in_array($plan_id, $visited, \true) || count($visited) > \AmeliaStay\Domain\RatePlan\Service\RatePlanHierarchyValidator::MAX_DEPTH_INDEX) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_hierarchy');
        }
        $visited[] = $plan_id;
        $result[self::key($row)] = $row;
        if (count($result) > 50000) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('scope_too_large');
        }
        foreach ($children[$plan_id] ?? array() as $child) {
            $key = $child->get_id() . ':' . $row['accommodation_type_id'] . ':' . $row['date'];
            if (!empty($stored[$key]['is_override'])) {
                $skipped[$key] = $stored[$key];
                continue;
            }
            $this->validate_child($child);
            $computed = (new \AmeliaStay\Domain\RatePlan\Service\DerivedRateEngine())->compute_derived_rates($child, new NightlyRateCollection(array(NightlyRate::create($row))));
            foreach ($computed as $rate) {
                $this->walk($rate->to_array(), $children, $stored, $visited, $result, $skipped);
            }
        }
    }
    /**
     * Validate total hierarchy depth, including ancestors above an override target.
     *
     * @param RatePlan $child Descendant being recalculated.
     */
    private function validate_child(RatePlan $child): void
    {
        $identifier = (int) $child->get_id();
        if (isset($this->validated[$identifier])) {
            return;
        }
        \AmeliaStay\Domain\RatePlan\Service\RatePlanHierarchyValidator::assert_assignable_parent($child->get_property_id(), $identifier, (int) $child->get_parent_rate_plan_id(), fn(int $id): ?RatePlan => $this->plans[$id] ?? null);
        $this->validated[$identifier] = \true;
    }
    /**
     * Stable nightly natural key.
     *
     * @param array<string, mixed> $row Rate row.
     * @return string
     */
    public static function key(array $row): string
    {
        return $row['rate_plan_id'] . ':' . $row['accommodation_type_id'] . ':' . $row['date'];
    }
}
