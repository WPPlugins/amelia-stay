<?php

/**
 * REST request normalization for booking auto-assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentPlanner;
use AmeliaStay\Domain\Exception\BookingException;
use WP_REST_Request;
/**
 * Validates preview selections and commit proposals before use-case execution.
 */
final class BookingAutoAssignmentRequestHydrator
{
    /**
     * Normalize a preview request.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return array{property_id:int,booking_ids:int[]|null}
     */
    public function preview(WP_REST_Request $request): array
    {
        $property_id = $this->property_id($request);
        if (!$request->has_param('booking_ids')) {
            return array('property_id' => $property_id, 'booking_ids' => null);
        }
        return array('property_id' => $property_id, 'booking_ids' => $this->positive_unique_ids($request->get_param('booking_ids')));
    }
    /**
     * Normalize a commit request.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return array{property_id:int,version_token:string,proposals:array<int,array{booking_id:int,accommodation_id:int,expected_version:string}>}
     *
     * @throws BookingException When the token or proposals are malformed.
     */
    public function commit(WP_REST_Request $request): array
    {
        $token = $request->get_param('version_token');
        $proposals = $request->get_param('proposals');
        if (!\is_string($token) || '' === \trim($token) || !\is_array($proposals) || array() === $proposals) {
            throw $this->invalid_request();
        }
        if (\count($proposals) > BookingAutoAssignmentPlanner::MAX_BOOKINGS) {
            throw $this->too_many_bookings();
        }
        $normalized = array();
        $booking_ids = array();
        foreach ($proposals as $proposal) {
            $normalized_proposal = $this->normalize_proposal($proposal);
            $booking_ids[] = $normalized_proposal['booking_id'];
            $normalized[] = $normalized_proposal;
        }
        if (\count(\array_unique($booking_ids)) !== \count($booking_ids)) {
            throw $this->invalid_request();
        }
        return array('property_id' => $this->property_id($request), 'version_token' => \trim($token), 'proposals' => $normalized);
    }
    /**
     * Required property scope.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @throws BookingException When property scope is missing.
     */
    private function property_id(WP_REST_Request $request): int
    {
        $value = $request->get_param('property_id');
        if (!\is_int($value) || $value < 1) {
            throw new BookingException('property_id is required.', 'ameliastay_missing_property', 422);
        }
        return $value;
    }
    /**
     * Normalize selected booking ids.
     *
     * @param mixed $value Raw request value.
     *
     * @return int[]
     *
     * @throws BookingException When ids are missing, duplicated, or invalid.
     */
    private function positive_unique_ids($value): array
    {
        if (!\is_array($value) || array() === $value) {
            throw $this->invalid_request();
        }
        if (\count($value) > BookingAutoAssignmentPlanner::MAX_BOOKINGS) {
            throw $this->too_many_bookings();
        }
        $ids = \array_values($value);
        foreach ($ids as $id) {
            if (!\is_int($id) || $id < 1) {
                throw $this->invalid_request();
            }
        }
        if (\count(\array_unique($ids)) !== \count($ids)) {
            throw $this->invalid_request();
        }
        return $ids;
    }
    /**
     * Normalize one exact commit proposal.
     *
     * @param mixed $proposal Raw proposal.
     *
     * @return array{booking_id:int,accommodation_id:int,expected_version:string}
     *
     * @throws BookingException When a proposal field is malformed.
     */
    private function normalize_proposal($proposal): array
    {
        if (!\is_array($proposal)) {
            throw $this->invalid_request();
        }
        $booking_id = $proposal['booking_id'] ?? null;
        $accommodation_id = $proposal['accommodation_id'] ?? null;
        $expected_version = $proposal['expected_version'] ?? null;
        if (!\is_int($booking_id) || $booking_id < 1 || !\is_int($accommodation_id) || $accommodation_id < 1) {
            throw $this->invalid_request();
        }
        if (!\is_string($expected_version) || 1 !== \preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $expected_version)) {
            throw $this->invalid_request();
        }
        return array('booking_id' => $booking_id, 'accommodation_id' => $accommodation_id, 'expected_version' => $expected_version);
    }
    /**
     * Standard malformed-request exception.
     */
    private function invalid_request(): BookingException
    {
        return new BookingException('Auto-assignment requests require unique positive booking ids and valid preview proposals.', 'ameliastay_auto_assignment_invalid_request', 422);
    }
    /**
     * Standard synchronous request-size exception.
     */
    private function too_many_bookings(): BookingException
    {
        return new BookingException('Auto-assignment supports at most 250 bookings per preview.', 'ameliastay_auto_assignment_too_many_bookings', 422);
    }
}
