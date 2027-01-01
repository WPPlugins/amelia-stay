<?php

/**
 * Plan order and stop-sell cascade boundaries for restriction reads.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Restriction\Service;

defined( 'ABSPATH' ) || exit;

/** Follow each existing, non-deleted parent once, nearest first. */
final class RestrictionChain
{
    /**
     * Stop-sell eligibility in derivation order.
     *
     * @var array<int, bool>
     */
    private array $cascade = array();
    /**
     * Build both inheritance paths in one walk.
     *
     * @param array<int, array<string, mixed>> $plans Property plans keyed by id.
     * @param int                              $plan_id Selected plan.
     */
    public function __construct(array $plans, int $plan_id)
    {
        $enabled = \true;
        while ($plan_id > 0 && !isset($this->cascade[$plan_id])) {
            $this->cascade[$plan_id] = $enabled;
            $plan = $plans[$plan_id] ?? array();
            $enabled = $enabled && !empty($plan['cascade_stop_sell']);
            $plan_id = (int) ($plan['parent_rate_plan_id'] ?? 0);
            if (!isset($plans[$plan_id]) || 'deleted' === $plans[$plan_id]['status']) {
                break;
            }
        }
    }
    /**
     * Selected plan followed by derivation ancestors.
     *
     * @return int[]
     */
    public function plan_ids(): array
    {
        return array_keys($this->cascade);
    }
    /**
     * Is this scope shared or in the derivation chain?
     *
     * @param int $scope Plan id or zero for the shared scope.
     */
    public function includes(int $scope): bool
    {
        return 0 === $scope || isset($this->cascade[$scope]);
    }
    /**
     * Does stop-sell reach the selected plan from this scope?
     *
     * @param int $scope Plan id in the chain.
     */
    public function applies_stop_sell(int $scope): bool
    {
        return $this->cascade[$scope];
    }
}
