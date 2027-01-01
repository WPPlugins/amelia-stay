<?php

/**
 * Rate plan eligibility check for a stay availability query.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Loads a rate plan and confirms it is eligible for the query context.
 */
final class StayRatePlanValidator implements \AmeliaStay\Domain\Availability\Service\StayRatePlanValidatorInterface
{
    /**
     * Rate plan metadata.
     *
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Constructor.
     *
     * @param RatePlanRepositoryInterface $rate_plans Rate plan metadata.
     */
    public function __construct(RatePlanRepositoryInterface $rate_plans)
    {
        $this->rate_plans = $rate_plans;
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityQuery $query Stay and context.
     * @return \AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult|\AmeliaStay\Domain\RatePlan\Entity\RatePlan
     */
    public function validate(AvailabilityQuery $query)
    {
        $rate_plan = $this->rate_plans->find_by_id(new EntityId($query->rate_plan_id));
        if (null === $rate_plan || $rate_plan->get_id() !== $query->rate_plan_id || $rate_plan->get_property_id() !== $query->property_id) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_RATE_PLAN);
        }
        if (!$query->context->admin_booking && !$rate_plan->is_eligible_for_public_booking()) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_RATE_PLAN);
        }
        if ($query->context->admin_booking && LifecycleStatus::Active()->value !== $rate_plan->get_status()) {
            return AvailabilityResult::create_unavailable(0, array(), AvailabilityReasons::INVALID_RATE_PLAN);
        }
        return $rate_plan;
    }
}
