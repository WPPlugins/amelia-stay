<?php

/**
 * Adds related plan and stay discount fields to rate plan payloads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\Pricing\Service\NoStayDiscountFields;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/** Resolves inheritance once per property, including ancestors outside the current page. */
final class RatePlanApiEnricher
{
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Stay discount fields of the registered provider; core's has none.
     *
     * @var StayDiscountFieldsInterface
     */
    private StayDiscountFieldsInterface $discount;
    /**
     * Constructor.
     *
     * @param RatePlanRepositoryInterface      $rate_plans Rate plans.
     * @param StayDiscountFieldsInterface|null $discount   Stay discount fields; none when omitted.
     */
    public function __construct(RatePlanRepositoryInterface $rate_plans, ?StayDiscountFieldsInterface $discount = null)
    {
        $this->rate_plans = $rate_plans;
        $this->discount = $discount ?? new NoStayDiscountFields();
    }
    /**
     * Enrich a mutation response without querying warning-only restriction data.
     *
     * @param RatePlan $plan Rate plan entity.
     * @return array<string, mixed>
     */
    public function enrich_one(RatePlan $plan): array
    {
        return $this->enrich_list(array($plan))[0];
    }
    /**
     * Add detail-only data (such as warnings) to the single-plan GET, never after a committed write.
     *
     * @param RatePlan $plan Rate plan entity.
     * @return array<string, mixed>
     */
    public function enrich_detail(RatePlan $plan): array
    {
        return array_merge($this->enrich_one($plan), $this->discount->read_detail($plan));
    }
    /**
     * Load all related plans once, without per-parent or per-date queries.
     *
     * @param RatePlan[] $plans Rate plans belonging to one property.
     * @return list<array<string, mixed>>
     */
    public function enrich_list(array $plans): array
    {
        if (array() === $plans) {
            return array();
        }
        $related = array();
        $parents = array_filter($plans, static fn(RatePlan $plan): bool => $plan->is_derived());
        $loaded = array() === $parents ? $plans : $this->rate_plans->find_by_property(new EntityId($plans[0]->get_property_id()), new RatePlanQueryFilter(null, null, \PHP_INT_MAX));
        foreach ($loaded as $plan) {
            $related[$plan->get_id()] = $plan;
        }
        $discount = $this->discount;
        return array_map(static function (RatePlan $plan) use ($related, $discount): array {
            $data = $plan->to_api_array();
            $data['parent_rate_plan_name'] = ($nullsafeVariable1 = $related[$plan->get_parent_rate_plan_id()] ?? null) ? $nullsafeVariable1->get_name() : null;
            return array_merge($data, $discount->read($plan, $related));
        }, $plans);
    }
}
