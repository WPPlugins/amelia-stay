<?php

/**
 * Preview planner for deterministic booking auto-assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Repository\BookingAutoAssignmentReadRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\RoomAssignmentRanker;
use AmeliaStay\Domain\Exception\BookingException;
/**
 * Plans best-effort room assignments from a consistent bulk snapshot.
 */
final class BookingAutoAssignmentPlanner
{
    /**
     * @var BookingAutoAssignmentReadRepositoryInterface
     */
    private BookingAutoAssignmentReadRepositoryInterface $read_model;
    /**
     * @var BookingAutoAssignmentCandidateEvaluator
     */
    private \AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator $evaluator;
    /** Maximum bookings handled by one synchronous preview. */
    public const MAX_BOOKINGS = 250;
    /**
     * Constructor.
     *
     * @param BookingAutoAssignmentReadRepositoryInterface $read_model Bulk assignment reads.
     * @param BookingAutoAssignmentCandidateEvaluator      $evaluator  Candidate evaluator.
     */
    public function __construct(BookingAutoAssignmentReadRepositoryInterface $read_model, \AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator $evaluator)
    {
        $this->read_model = $read_model;
        $this->evaluator = $evaluator;
    }
    /**
     * Preview assignments for all eligible bookings or an explicit selection.
     *
     * @param int        $property_id Property scope.
     * @param int[]|null $booking_ids Selected booking ids, or null for all.
     *
     * @return array<string,mixed>
     *
     * @throws BookingException When request size or identifiers are invalid.
     */
    public function preview(int $property_id, ?array $booking_ids = null): array
    {
        $this->assert_request($property_id, $booking_ids);
        $bookings = $this->read_model->find_candidate_bookings($property_id, $booking_ids, self::MAX_BOOKINGS + 1);
        if (\count($bookings) > self::MAX_BOOKINGS) {
            throw $this->too_many_bookings();
        }
        \usort($bookings, fn(array $left, array $right): int => $this->compare_bookings($left, $right));
        $skipped = $this->missing_selection_items($booking_ids, $bookings);
        if (array() === $bookings) {
            return $this->result($this->requested_count($booking_ids, $bookings), array(), $skipped);
        }
        $rooms = $this->read_model->find_rooms($property_id, $this->unique_int_column($bookings, 'accommodation_type_id'));
        $range = $this->booking_range($bookings);
        $room_ids = $this->unique_int_column($rooms, 'accommodation_id');
        $assigned = $this->evaluator->index_by_accommodation($this->read_model->find_assigned_stays($property_id, $room_ids, $range['from'], $range['to']));
        $blocks = $this->evaluator->index_by_accommodation($this->read_model->find_external_blocks($property_id, $room_ids, $range['from'], $range['to']));
        $periods = $this->evaluator->index_by_accommodation($this->read_model->find_service_periods($property_id, $room_ids, $range['from'], $range['to']));
        $proposals = array();
        $provisional = array();
        foreach ($bookings as $booking) {
            $options = $this->evaluator->rank_options($booking, $rooms, $assigned, $periods, $provisional, $blocks);
            $choice = $this->evaluator->first_auto_assignable($options);
            if (null === $choice) {
                $skipped[] = $this->unassigned_item($booking, $options);
                continue;
            }
            $proposal = $this->proposal($booking, $choice);
            $proposals[] = $proposal;
            $provisional[(int) $proposal['accommodation_id']][] = array('accommodation_id' => $proposal['accommodation_id'], 'check_in' => $booking['check_in'], 'check_out' => $booking['check_out']);
        }
        return $this->result($this->requested_count($booking_ids, $bookings), $proposals, $skipped);
    }
    /**
     * Validate property, selection values, and synchronous request size.
     *
     * @param int        $property_id Property scope.
     * @param int[]|null $booking_ids Selected booking ids.
     *
     * @throws BookingException When the scope, selection, or size is invalid.
     */
    private function assert_request(int $property_id, ?array $booking_ids): void
    {
        if ($property_id < 1) {
            throw new BookingException('property_id is required.', 'ameliastay_missing_property', 422);
        }
        if (null === $booking_ids) {
            return;
        }
        if (\count($booking_ids) > self::MAX_BOOKINGS) {
            throw $this->too_many_bookings();
        }
        $valid_ids = \array_filter($booking_ids, static fn(int $id): bool => $id > 0);
        if (array() === $booking_ids || \count($valid_ids) !== \count($booking_ids) || \count(\array_unique($booking_ids)) !== \count($booking_ids)) {
            throw new BookingException('booking_ids must contain unique positive integers.', 'ameliastay_auto_assignment_invalid_booking_ids', 422);
        }
    }
    /**
     * Standard request-size exception.
     */
    private function too_many_bookings(): BookingException
    {
        return new BookingException('Auto-assignment supports at most 250 bookings per preview.', 'ameliastay_auto_assignment_too_many_bookings', 422);
    }
    /**
     * Selection ids omitted from the eligible property-scoped query.
     *
     * @param int[]|null                     $booking_ids Requested ids.
     * @param array<int,array<string,mixed>> $bookings   Eligible rows.
     *
     * @return array<int,array<string,mixed>>
     */
    private function missing_selection_items(?array $booking_ids, array $bookings): array
    {
        if (null === $booking_ids) {
            return array();
        }
        $eligible_ids = $this->unique_int_column($bookings, 'booking_id');
        $missing = \array_diff($booking_ids, $eligible_ids);
        return \array_map(static fn(int $booking_id): array => array('booking_id' => $booking_id, 'code' => 'ameliastay_auto_assignment_booking_not_eligible', 'message' => 'The booking is not eligible for automatic room assignment.'), \array_values($missing));
    }
    /**
     * Build one signed-token-ready proposal.
     *
     * @param array<string,mixed> $booking Booking row.
     * @param array<string,mixed> $room    Ranked room.
     *
     * @return array<string,mixed>
     */
    private function proposal(array $booking, array $room): array
    {
        return array('booking_id' => (int) $booking['booking_id'], 'booking_number' => (string) $booking['booking_number'], 'expected_version' => (string) $booking['expected_version'], 'accommodation_id' => (int) $room['accommodation_id'], 'accommodation_number' => (string) $room['accommodation_number'], 'rank' => (int) $room['rank'], 'ranking_reasons' => $room['ranking_reasons']);
    }
    /**
     * Explain why a booking did not receive an automatic proposal.
     *
     * @param array<string,mixed>            $booking Booking row.
     * @param array<int,array<string,mixed>> $options Ranked room options.
     *
     * @return array<string,mixed>
     */
    private function unassigned_item(array $booking, array $options): array
    {
        $has_warning = \false;
        foreach ($options as $option) {
            $has_warning = $has_warning || 'warning' === (string) $option['eligibility'];
        }
        return array('booking_id' => (int) $booking['booking_id'], 'booking_number' => (string) $booking['booking_number'], 'code' => $has_warning ? 'ameliastay_auto_assignment_warning_only' : 'ameliastay_auto_assignment_no_room', 'message' => $has_warning ? 'Only rooms requiring manual warning review are available.' : 'No automatically assignable room is available.');
    }
    /**
     * Overall preview result.
     *
     * @param int                            $requested Number requested.
     * @param array<int,array<string,mixed>> $proposals Proposed assignments.
     * @param array<int,array<string,mixed>> $skipped   Skipped bookings.
     *
     * @return array<string,mixed>
     */
    private function result(int $requested, array $proposals, array $skipped): array
    {
        $proposed = \count($proposals);
        return array('outcome' => 0 === $proposed ? 'none' : (array() === $skipped ? 'ready' : 'partial'), 'ranking_strategy' => RoomAssignmentRanker::STRATEGY, 'summary' => array('requested' => $requested, 'proposed' => $proposed, 'skipped' => \count($skipped)), 'proposals' => $proposals, 'skipped' => $skipped);
    }
    /**
     * Number of user-targeted bookings.
     *
     * @param int[]|null                     $booking_ids Selected ids.
     * @param array<int,array<string,mixed>> $bookings   Eligible bookings.
     */
    private function requested_count(?array $booking_ids, array $bookings): int
    {
        return null !== $booking_ids ? \count($booking_ids) : \count($bookings);
    }
    /**
     * Preview date horizon.
     *
     * @param array<int,array<string,mixed>> $bookings Eligible bookings.
     *
     * @return array{from:string,to:string}
     */
    private function booking_range(array $bookings): array
    {
        $check_ins = \array_column($bookings, 'check_in');
        $check_outs = \array_column($bookings, 'check_out');
        \sort($check_ins);
        \sort($check_outs);
        return array('from' => (string) $check_ins[0], 'to' => (string) $check_outs[\count($check_outs) - 1]);
    }
    /**
     * Unique positive integers from a result column.
     *
     * @param array<int,array<string,mixed>> $rows Rows.
     * @param string                         $column Column name.
     *
     * @return int[]
     */
    private function unique_int_column(array $rows, string $column): array
    {
        return \array_values(\array_unique(\array_map(static fn($value): int => (int) $value, \array_column($rows, $column))));
    }
    /**
     * Deterministic booking processing order.
     *
     * @param array<string,mixed> $left  First booking.
     * @param array<string,mixed> $right Second booking.
     */
    private function compare_bookings(array $left, array $right): int
    {
        foreach (array('check_in', 'status_order', 'created_at', 'booking_id') as $field) {
            $comparison = 'status_order' === $field ? $this->status_priority((string) $left['status']) <=> $this->status_priority((string) $right['status']) : $left[$field] <=> $right[$field];
            if (0 !== $comparison) {
                return $comparison;
            }
        }
        return 0;
    }
    /**
     * Operational lifecycle priority for same-day arrivals.
     *
     * @param string $status Booking status.
     */
    private function status_priority(string $status): int
    {
        switch ($status) {
            case 'checked_in':
                return 0;
            case 'confirmed':
                return 1;
            default:
                return 2;
        }
    }
}
