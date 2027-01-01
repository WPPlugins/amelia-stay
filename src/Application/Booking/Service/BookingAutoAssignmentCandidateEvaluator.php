<?php

/**
 * Candidate evaluation for booking auto-assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Service\BookingAssignmentPolicy;
use AmeliaStay\Domain\Booking\Service\RoomAssignmentRanker;
/**
 * Evaluates room availability against persisted and provisional date ranges.
 */
final class BookingAutoAssignmentCandidateEvaluator
{
    /**
     * @var BookingAssignmentPolicy
     */
    private BookingAssignmentPolicy $policy;
    /**
     * @var RoomAssignmentRanker
     */
    private RoomAssignmentRanker $ranker;
    /**
     * Constructor.
     *
     * @param BookingAssignmentPolicy $policy Shared eligibility rules.
     * @param RoomAssignmentRanker    $ranker Operational-readiness ranker.
     */
    public function __construct(BookingAssignmentPolicy $policy, RoomAssignmentRanker $ranker)
    {
        $this->policy = $policy;
        $this->ranker = $ranker;
    }
    /**
     * Rank same-type rooms for one booking.
     *
     * @param array<string,mixed>                       $booking     Booking candidate.
     * @param array<int,array<string,mixed>>            $rooms       Active rooms.
     * @param array<int,array<int,array<string,mixed>>> $assigned    Existing stays indexed by room.
     * @param array<int,array<int,array<string,mixed>>> $periods     Service periods indexed by room.
     * @param array<int,array<int,array<string,mixed>>> $provisional Earlier proposals indexed by room.
     * @param array<int,array<int,array<string,mixed>>> $blocks Fixed blocks indexed by room.
     *
     * @return array<int,array<string,mixed>>
     */
    public function rank_options(array $booking, array $rooms, array $assigned, array $periods, array $provisional, array $blocks = array()): array
    {
        $options = array();
        foreach ($rooms as $room) {
            if ((int) $room['accommodation_type_id'] !== (int) $booking['accommodation_type_id']) {
                continue;
            }
            $room_id = (int) $room['accommodation_id'];
            $evaluation = $this->policy->evaluate($this->has_service_status($room_id, 'out_of_order', $booking, $periods[$room_id] ?? array()), $this->has_stay_overlap($room_id, $booking, $assigned[$room_id] ?? array()) || $this->has_stay_overlap($room_id, $booking, $provisional[$room_id] ?? array()), $this->has_service_status($room_id, 'out_of_service', $booking, $periods[$room_id] ?? array()), $this->has_stay_overlap($room_id, $booking, $blocks[$room_id] ?? array()));
            $options[] = \array_merge($room, $evaluation);
        }
        return $this->ranker->rank($options);
    }
    /**
     * Index a snapshot once so room evaluation only scans that room's ranges.
     *
     * @param array<int,array<string,mixed>> $rows Stays or service periods.
     * @return array<int,array<int,array<string,mixed>>>
     */
    public function index_by_accommodation(array $rows): array
    {
        $indexed = array();
        foreach ($rows as $row) {
            $indexed[(int) $row['accommodation_id']][] = $row;
        }
        return $indexed;
    }
    /**
     * First room eligible for automatic assignment.
     *
     * @param array<int,array<string,mixed>> $options Ranked options.
     *
     * @return array<string,mixed>|null
     */
    public function first_auto_assignable(array $options): ?array
    {
        foreach ($options as $option) {
            if (\true === $option['auto_assignable']) {
                return $option;
            }
        }
        return null;
    }
    /**
     * Determine whether a room has an overlapping stay.
     *
     * @param int                            $room_id Room id.
     * @param array<string,mixed>            $booking Booking candidate.
     * @param array<int,array<string,mixed>> $stays Existing or provisional stays.
     */
    private function has_stay_overlap(int $room_id, array $booking, array $stays): bool
    {
        foreach ($stays as $stay) {
            if ((int) $stay['accommodation_id'] === $room_id && $this->ranges_overlap($booking, $stay)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Determine whether a room has an overlapping service status.
     *
     * @param int                            $room_id Room id.
     * @param string                         $status  Service status.
     * @param array<string,mixed>            $booking Booking candidate.
     * @param array<int,array<string,mixed>> $periods Service periods.
     */
    private function has_service_status(int $room_id, string $status, array $booking, array $periods): bool
    {
        foreach ($periods as $period) {
            $period_end = $period['end_date'] ?? null;
            if ((int) $period['accommodation_id'] === $room_id && (string) $period['service_status'] === $status && (string) $period['start_date'] < (string) $booking['check_out'] && (null === $period_end || (string) $period_end > (string) $booking['check_in'])) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Hotel-date overlap with exclusive checkout.
     *
     * @param array<string,mixed> $left  First range.
     * @param array<string,mixed> $right Second range.
     */
    private function ranges_overlap(array $left, array $right): bool
    {
        return (string) $left['check_in'] < (string) $right['check_out'] && (string) $left['check_out'] > (string) $right['check_in'];
    }
}
