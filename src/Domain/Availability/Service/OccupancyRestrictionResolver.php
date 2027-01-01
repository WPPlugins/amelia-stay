<?php

/**
 * Occupancy validation helper for availability checks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
/**
 * Produces occupancy violations from accommodation-type limits and requested guest counts.
 */
final class OccupancyRestrictionResolver
{
    /**
     * Build occupancy violation or null when constraints are satisfied.
     *
     * @param array<string, mixed> $rt_row   From accommodation type aggregate array payload.
     * @param int                  $adults   Adult count.
     * @param int                  $children Child count.
     *
     * @return RestrictionViolation|null
     */
    public function resolve_from_accommodation_row(array $rt_row, int $adults, int $children): ?RestrictionViolation
    {
        if ($adults < 1) {
            return new RestrictionViolation(AvailabilityReasons::INVALID_OCCUPANCY, null, array('adults' => $adults, 'children' => $children, 'reason' => 'at_least_one_adult'));
        }
        if ($children < 0) {
            return new RestrictionViolation(AvailabilityReasons::INVALID_OCCUPANCY, null, array('children' => $children, 'reason' => 'negative_children'));
        }
        return $this->check_limits(\AmeliaStay\Domain\Availability\Service\OccupancyLimits::from_accommodation_row($rt_row), $adults, $children);
    }
    /**
     * Check adult, child and total occupancy against parsed limits.
     *
     * @param OccupancyLimits $limits   Resolved upper bounds.
     * @param int             $adults   Adult count.
     * @param int             $children Child count.
     *
     * @return RestrictionViolation|null
     */
    private function check_limits(\AmeliaStay\Domain\Availability\Service\OccupancyLimits $limits, int $adults, int $children): ?RestrictionViolation
    {
        if (null !== $limits->max_adults && $adults > $limits->max_adults) {
            return new RestrictionViolation(AvailabilityReasons::INVALID_OCCUPANCY, null, array('adults' => $adults, 'max_adults' => $limits->max_adults));
        }
        if (null !== $limits->max_children && $children > $limits->max_children) {
            return new RestrictionViolation(AvailabilityReasons::INVALID_OCCUPANCY, null, array('children' => $children, 'max_children' => $limits->max_children));
        }
        if (null !== $limits->max_occupancy && $adults + $children > $limits->max_occupancy) {
            return new RestrictionViolation(AvailabilityReasons::INVALID_OCCUPANCY, null, array('guests' => $adults + $children, 'max_occupancy' => $limits->max_occupancy));
        }
        return null;
    }
}
