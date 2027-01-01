<?php

/**
 * Contract for validating a rate plan against an availability query.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
/**
 * Validates that a rate plan exists and is eligible for the query context.
 */
interface StayRatePlanValidatorInterface
{
    /**
     * Loads and validates the rate plan for the query.
     *
     * @param AvailabilityQuery $query Stay and context.
     *
     * @return AvailabilityResult|RatePlan An error result, or the valid rate plan.
     */
    public function validate(AvailabilityQuery $query);
}
