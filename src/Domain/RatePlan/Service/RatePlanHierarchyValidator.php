<?php

/**
 * Validates parent assignment for derived rate plans (chain depth, cycles).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Pure validation using a caller-supplied parent loader.
 */
final class RatePlanHierarchyValidator
{
    /**
     * Maximum derived depth index: root=0, child=1, grandchild=2.
     */
    public const MAX_DEPTH_INDEX = 2;
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Assert a rate plan may use the given parent (same property, active, no cycle, depth).
     *
     * @param int                      $property_id Property id.
     * @param int|null                 $current_id  Rate plan id when updating; null on create.
     * @param int                      $parent_id   Proposed parent rate plan id.
     * @param callable(int): ?RatePlan $load_parent Returns parent entity or null if missing.
     *
     * @return void
     *
     * @throws PricingException With ticket error codes.
     */
    public static function assert_assignable_parent(int $property_id, ?int $current_id, int $parent_id, callable $load_parent): void
    {
        if ($parent_id < 1) {
            throw new PricingException('Parent rate plan id is invalid.', 'ameliastay_rate_plan_parent_not_found', 404, array('field' => 'parent_rate_plan_id'));
        }
        if (null !== $current_id && $parent_id === $current_id) {
            throw new PricingException('Rate plan cannot be its own parent.', 'ameliastay_rate_plan_circular_reference', 422, array('field' => 'parent_rate_plan_id'));
        }
        $parent = $load_parent($parent_id);
        if (null === $parent) {
            throw new PricingException('Parent rate plan was not found.', 'ameliastay_rate_plan_parent_not_found', 404, array('field' => 'parent_rate_plan_id'));
        }
        if ($parent->get_property_id() !== $property_id) {
            throw new PricingException('Parent rate plan belongs to a different property.', 'ameliastay_rate_plan_cross_property_parent', 422, array('field' => 'parent_rate_plan_id'));
        }
        if (LifecycleStatus::Active()->value !== $parent->get_status()) {
            throw new PricingException('Parent rate plan was not found.', 'ameliastay_rate_plan_parent_not_found', 404, array('field' => 'parent_rate_plan_id'));
        }
        self::assert_no_cycle($current_id, $parent_id, $load_parent);
        $parent_depth = self::depth_of($parent_id, $load_parent);
        if ($parent_depth + 1 > self::MAX_DEPTH_INDEX) {
            throw new PricingException('Rate plan hierarchy cannot exceed three levels.', 'ameliastay_rate_plan_chain_too_deep', 422, array('field' => 'parent_rate_plan_id'));
        }
    }
    /**
     * Walk up from proposed parent; if we hit the current plan, the parent is a descendant.
     *
     * @param int|null                 $current_id  Current plan id.
     * @param int                      $parent_id   Proposed parent.
     * @param callable(int): ?RatePlan $load_parent Parent loader.
     *
     * @return void
     *
     * @throws PricingException When circular.
     */
    private static function assert_no_cycle(?int $current_id, int $parent_id, callable $load_parent): void
    {
        if (null === $current_id) {
            return;
        }
        $cursor = $parent_id;
        $seen = array();
        while ($cursor >= 1) {
            if ($cursor === $current_id) {
                throw new PricingException('Rate plan parent would create a circular reference.', 'ameliastay_rate_plan_circular_reference', 422, array('field' => 'parent_rate_plan_id'));
            }
            if (isset($seen[$cursor])) {
                break;
            }
            $seen[$cursor] = \true;
            $node = $load_parent($cursor);
            if (null === $node) {
                break;
            }
            $next = $node->get_parent_rate_plan_id();
            $cursor = null !== $next && $next > 0 ? $next : 0;
        }
    }
    /**
     * Depth of a node: 0 = base, 1 = child of base, 2 = grandchild.
     *
     * @param int                      $id          Rate plan id.
     * @param callable(int): ?RatePlan $load_parent Parent loader.
     * @param int                      $guard       Recursion guard for corrupted deep chains.
     *
     * @return int
     */
    private static function depth_of(int $id, callable $load_parent, int $guard = 0): int
    {
        if ($guard > self::MAX_DEPTH_INDEX + 1) {
            return $guard;
        }
        $node = $load_parent($id);
        if (null === $node) {
            return 0;
        }
        $pp = $node->get_parent_rate_plan_id();
        if (null === $pp || $pp < 1) {
            return 0;
        }
        return 1 + self::depth_of($pp, $load_parent, $guard + 1);
    }
}
