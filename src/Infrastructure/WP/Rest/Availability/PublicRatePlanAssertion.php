<?php

/**
 * Validates a rate plan for public availability REST handlers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Ensures a plan exists on the property and is public-bookable.
 */
final class PublicRatePlanAssertion
{
    /**
     * Ensure rate plan exists on the property and is public-bookable.
     *
     * @param RatePlanRepositoryInterface $rate_plans   Plans repository.
     * @param int                         $property_id  Property id.
     * @param int                         $rate_plan_id Rate plan id.
     *
     * @throws PricingException When invalid.
     */
    public static function assert_for_property(RatePlanRepositoryInterface $rate_plans, int $property_id, int $rate_plan_id): void
    {
        $plan = $rate_plans->find_by_id(new EntityId($rate_plan_id));
        if (null === $plan || $plan->get_id() !== $rate_plan_id || $plan->get_property_id() !== $property_id || !$plan->is_eligible_for_public_booking()) {
            throw new PricingException(\esc_html__('Rate plan is not available.', 'amelia-stay'), 'ameliastay_availability_invalid_rate_plan', 422, array('field' => 'rate_plan_id'));
        }
    }
}
