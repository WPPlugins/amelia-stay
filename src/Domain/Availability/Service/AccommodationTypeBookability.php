<?php

/**
 * Turns the per-plan availability of one accommodation type into one answer for the type.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\TypeBookability;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
/**
 * Summarises the results {@see AvailabilityEngineInterface::check_stays()} returns for one accommodation type.
 */
final class AccommodationTypeBookability
{
    /**
     * Reasons that close the whole type whatever the rate plan.
     */
    private const TYPE_REASONS = array(AvailabilityReasons::INVALID_DATES, AvailabilityReasons::INVALID_ROOM_TYPE, AvailabilityReasons::INVALID_OCCUPANCY, AvailabilityReasons::NO_ACCOMMODATIONS, AvailabilityReasons::BUFFER_NIGHT_CONFLICT);
    /**
     * Reasons that mean the plan is not sold for this type on these dates.
     */
    private const NOT_SOLD_REASONS = array(AvailabilityReasons::MISSING_NIGHTLY_RATES, AvailabilityReasons::INVALID_RATE_PLAN);
    /**
     * Which restriction explains a type no plan can sell: the one a guest can act on first.
     */
    private const RESTRICTION_PRIORITY = array(RestrictionEvaluator::VIOLATION_MIN_LOS, RestrictionEvaluator::VIOLATION_MAX_LOS, RestrictionEvaluator::VIOLATION_CTA, RestrictionEvaluator::VIOLATION_CTD, RestrictionEvaluator::VIOLATION_MIN_ADVANCE, RestrictionEvaluator::VIOLATION_STOP_SELL);
    /**
     * One answer for the type from the results of its rate plans.
     *
     * @param array<int, AvailabilityResult> $results Results keyed by rate plan id.
     */
    public function summarize(array $results): TypeBookability
    {
        $plans = array();
        foreach ($results as $rate_plan_id => $result) {
            $reason = $result->unavailable_reason();
            if (\in_array($reason, self::TYPE_REASONS, \true)) {
                return new TypeBookability(\false, $reason, $result->violations(), 0, array());
            }
            if (!\in_array($reason, self::NOT_SOLD_REASONS, \true)) {
                $plans[$rate_plan_id] = $result;
            }
        }
        if (array() === $plans) {
            return new TypeBookability(\false, AvailabilityReasons::MISSING_NIGHTLY_RATES, array(), 0, array());
        }
        foreach ($plans as $result) {
            if ($result->is_available()) {
                return new TypeBookability(\true, null, array(), $result->available_units(), $plans);
            }
        }
        $closing = $this->closing_result($plans);
        return new TypeBookability(\false, $closing->unavailable_reason(), $closing->violations(), 0, $plans);
    }
    /**
     * The restricted plan whose reason speaks for the type.
     *
     * @param non-empty-array<int, AvailabilityResult> $plans Restricted plans.
     */
    private function closing_result(array $plans): AvailabilityResult
    {
        foreach (self::RESTRICTION_PRIORITY as $code) {
            foreach ($plans as $result) {
                if ($code === $result->unavailable_reason()) {
                    return $result;
                }
            }
        }
        return \reset($plans);
    }
}
