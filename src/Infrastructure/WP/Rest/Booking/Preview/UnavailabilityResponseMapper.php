<?php

/**
 * Maps an unavailability result to the appropriate REST error response.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
use Closure;
use WP_REST_Response;
/**
 * Translates unavailability reasons into REST error responses.
 */
final class UnavailabilityResponseMapper implements \AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\UnavailabilityResponseMapperInterface
{
    /**
     * REST error factory with the same signature as AbstractController::error().
     *
     * @var Closure
     */
    private Closure $rest_error;
    /**
     * Constructor.
     *
     * @param Closure $rest_error REST error factory.
     */
    public function __construct(Closure $rest_error)
    {
        $this->rest_error = $rest_error;
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityResult $avail        Engine result for the stay.
     * @param bool               $use_override Whether a nightly rate override replaces the rate plan.
     */
    public function map(AvailabilityResult $avail, bool $use_override): ?WP_REST_Response
    {
        if ($avail->is_available()) {
            return null;
        }
        $reason = (string) $avail->unavailable_reason();
        $violations = $this->violations($avail);
        $primary = $this->primary_violation($violations, $reason);
        if (!$use_override && AvailabilityReasons::INVALID_RATE_PLAN === $reason) {
            return ($this->rest_error)('ameliastay_booking_rate_plan_not_found', \__('The selected rate plan is not valid for this stay.', 'amelia-stay'), 422);
        }
        $reason_map = array(AvailabilityReasons::INVALID_DATES => array('code' => 'ameliastay_booking_invalid_dates', 'message' => \__('Invalid stay dates.', 'amelia-stay'), 'status' => 422), AvailabilityReasons::INVALID_ROOM_TYPE => array('code' => 'ameliastay_booking_invalid_accommodation_type', 'message' => \__('Invalid accommodation type.', 'amelia-stay'), 'status' => 422), AvailabilityReasons::INVALID_OCCUPANCY => array('code' => 'ameliastay_booking_invalid_occupancy', 'message' => \__('Invalid occupancy for the selected accommodation type.', 'amelia-stay'), 'status' => 422), AvailabilityReasons::MISSING_NIGHTLY_RATES => array('code' => 'ameliastay_booking_missing_rates', 'message' => \__('A nightly rate is missing for one or more selected dates.', 'amelia-stay'), 'status' => 409), AvailabilityReasons::NO_ACCOMMODATIONS => array('code' => 'ameliastay_booking_inventory_unavailable', 'message' => \__('No accommodation is available for the selected dates, including preparation and turnover nights.', 'amelia-stay'), 'status' => 409), AvailabilityReasons::RANGE_TOO_LARGE => array('code' => 'ameliastay_booking_range_too_large', 'message' => \__('Stay date range is too large.', 'amelia-stay'), 'status' => 422), AvailabilityReasons::MAX_NIGHTS_TOO_LARGE => array('code' => 'ameliastay_booking_max_nights_exceeded', 'message' => \__('Stay exceeds maximum allowed nights.', 'amelia-stay'), 'status' => 422), AvailabilityReasons::BUFFER_NIGHT_CONFLICT => array('code' => 'ameliastay_booking_buffer_night_conflict', 'message' => \__('Preparation or turnover nights conflict with an existing booking.', 'amelia-stay'), 'status' => 409));
        if (isset($reason_map[$reason])) {
            $error = $reason_map[$reason];
            return ($this->rest_error)($error['code'], $error['message'], $error['status'], array(), array('violations' => $violations));
        }
        if (\is_array($primary)) {
            return ($this->rest_error)((string) $primary['code'], $this->violation_message($primary), 409, array(), array('violations' => $violations));
        }
        return ($this->rest_error)('ameliastay_booking_unavailable', \__('The requested stay is not available.', 'amelia-stay'), 409, array(), array('reason' => $reason, 'violations' => $violations));
    }
    /**
     * Choose the violation represented by the top-level reason.
     *
     * @param array<int, array{code:string,stay_date:string|null,detail:array<string,mixed>}> $violations Violations.
     * @param string                                                                          $reason Top-level unavailability reason.
     *
     * @return array{code:string,stay_date:string|null,detail:array<string,mixed>}|null
     */
    private function primary_violation(array $violations, string $reason): ?array
    {
        foreach ($violations as $violation) {
            if ($violation['code'] === $reason) {
                return $violation;
            }
        }
        return $violations[0] ?? null;
    }
    /**
     * Serialize restriction failures for API consumers.
     *
     * @param AvailabilityResult $availability Availability engine result.
     *
     * @return array<int, array{code:string,stay_date:string|null,detail:array<string,mixed>}>
     */
    private function violations(AvailabilityResult $availability): array
    {
        $result = array();
        foreach ($availability->violations() as $violation) {
            if (!$violation instanceof RestrictionViolation) {
                continue;
            }
            $result[] = array('code' => $violation->get_code(), 'stay_date' => null !== $violation->get_stay_date() ? $violation->get_stay_date()->format('Y-m-d') : null, 'detail' => $violation->get_detail());
        }
        return $result;
    }
    /**
     * Staff-facing message with exact restriction values where available.
     *
     * @param array{code:string,stay_date:string|null,detail:array<string,mixed>} $violation Violation.
     */
    private function violation_message(array $violation): string
    {
        $detail = $violation['detail'];
        switch ($violation['code']) {
            case RestrictionEvaluator::VIOLATION_MIN_LOS:
                return \sprintf(
                    /* translators: 1: minimum nights. 2: selected nights. */
                    \__('Minimum stay is %1$d nights; the selected stay is %2$d nights.', 'amelia-stay'),
                    (int) ($detail['min_los'] ?? 0),
                    (int) ($detail['requested_nights'] ?? 0)
                );
            case RestrictionEvaluator::VIOLATION_MAX_LOS:
                return \sprintf(
                    /* translators: 1: maximum nights. 2: selected nights. */
                    \__('Maximum stay is %1$d nights; the selected stay is %2$d nights.', 'amelia-stay'),
                    (int) ($detail['max_los'] ?? 0),
                    (int) ($detail['requested_nights'] ?? 0)
                );
            case RestrictionEvaluator::VIOLATION_CTA:
                return \__('Check-in is closed on the selected arrival date.', 'amelia-stay');
            case RestrictionEvaluator::VIOLATION_CTD:
                return \__('Check-out is closed on the selected departure date.', 'amelia-stay');
            case RestrictionEvaluator::VIOLATION_STOP_SELL:
                return \__('The selected rate plan is closed for one or more stay dates.', 'amelia-stay');
            case RestrictionEvaluator::VIOLATION_MIN_ADVANCE:
                return \sprintf(
                    /* translators: %d: required advance hours. */
                    \__('This rate requires booking at least %d hours before check-in.', 'amelia-stay'),
                    (int) ($detail['min_advance_hours'] ?? 0)
                );
            default:
                return \__('The requested stay is not available.', 'amelia-stay');
        }
    }
}
