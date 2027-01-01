<?php

/**
 * Unassigned-booking queue assignment summaries.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Repository\BookingAutoAssignmentReadRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeZone;
/**
 * Builds bulk availability summaries for the unassigned-booking queue.
 */
final class BookingAssignmentQueueSummaryService
{
    /**
     * @var BookingAutoAssignmentReadRepositoryInterface
     */
    private BookingAutoAssignmentReadRepositoryInterface $read_model;
    /**
     * @var BookingAutoAssignmentCandidateEvaluator
     */
    private \AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator $evaluator;
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /** Maximum bookings included in a synchronous whole-queue readiness summary. */
    public const MAX_BOOKINGS = \AmeliaStay\Application\Booking\Service\BookingAutoAssignmentPlanner::MAX_BOOKINGS;
    /**
     * Constructor.
     *
     * @param BookingAutoAssignmentReadRepositoryInterface $read_model Bulk assignment reads.
     * @param BookingAutoAssignmentCandidateEvaluator      $evaluator  Shared eligibility and ranking.
     * @param PropertyRepositoryInterface                  $properties Property timezone lookup.
     * @param ClockProviderInterface                       $clock      Current instant.
     */
    public function __construct(BookingAutoAssignmentReadRepositoryInterface $read_model, \AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator $evaluator, PropertyRepositoryInterface $properties, ClockProviderInterface $clock)
    {
        $this->read_model = $read_model;
        $this->evaluator = $evaluator;
        $this->properties = $properties;
        $this->clock = $clock;
    }
    /**
     * Summarize filtered unassigned bookings without provisional batch reservations.
     *
     * @param int                            $property_id Property scope.
     * @param array<int,array<string,mixed>> $bookings    Filtered queue candidates.
     *
     * @return array{summary:array{total:int,arriving_today:int,auto_assignable:int},by_booking:array<int,array<string,mixed>>}
     */
    public function summarize(int $property_id, array $bookings): array
    {
        $summary = array('total' => \count($bookings), 'arriving_today' => 0, 'auto_assignable' => 0);
        if (array() === $bookings) {
            return array('summary' => $summary, 'by_booking' => array());
        }
        $today = $this->local_today($property_id);
        foreach ($bookings as $booking) {
            if ($today === (string) $booking['check_in']) {
                ++$summary['arriving_today'];
            }
        }
        $type_ids = \array_values(\array_unique(\array_map(static fn(array $booking): int => (int) $booking['accommodation_type_id'], $bookings)));
        $rooms = $this->read_model->find_rooms($property_id, $type_ids);
        $room_ids = \array_map(static fn(array $room): int => (int) $room['accommodation_id'], $rooms);
        $range = $this->booking_range($bookings);
        $assigned = $this->evaluator->index_by_accommodation($this->read_model->find_assigned_stays($property_id, $room_ids, $range['from'], $range['to']));
        $blocks = $this->evaluator->index_by_accommodation($this->read_model->find_external_blocks($property_id, $room_ids, $range['from'], $range['to']));
        $periods = $this->evaluator->index_by_accommodation($this->read_model->find_service_periods($property_id, $room_ids, $range['from'], $range['to']));
        $by_booking = array();
        foreach ($bookings as $booking) {
            $options = $this->evaluator->rank_options($booking, $rooms, $assigned, $periods, array(), $blocks);
            $item = $this->summarize_options($options);
            if ('assignable' === $item['state']) {
                ++$summary['auto_assignable'];
            }
            $by_booking[(int) $booking['booking_id']] = $item;
        }
        return array('summary' => $summary, 'by_booking' => $by_booking);
    }
    /**
     * Summarize one ranked option set.
     *
     * @param array<int,array<string,mixed>> $options Ranked room options.
     *
     * @return array<string,mixed>
     */
    private function summarize_options(array $options): array
    {
        $counts = array('assignable' => 0, 'warning' => 0, 'blocked' => 0);
        $recommended = null;
        foreach ($options as $option) {
            $eligibility = (string) ($option['eligibility'] ?? 'blocked');
            ++$counts[\array_key_exists($eligibility, $counts) ? $eligibility : 'blocked'];
            if (\true === ($option['recommended'] ?? \false)) {
                $recommended = array('id' => (int) $option['accommodation_id'], 'number' => (string) $option['accommodation_number']);
            }
        }
        $state = $counts['assignable'] > 0 ? 'assignable' : ($counts['warning'] > 0 ? 'warning_only' : 'blocked');
        return array('state' => $state, 'assignable_count' => $counts['assignable'], 'warning_count' => $counts['warning'], 'blocked_count' => $counts['blocked'], 'recommended_accommodation' => $recommended);
    }
    /**
     * Determine the complete queue date horizon.
     *
     * @param array<int,array<string,mixed>> $bookings Queue candidates.
     *
     * @return array{from:string,to:string}
     */
    private function booking_range(array $bookings): array
    {
        $from = \array_map(static fn(array $booking): string => (string) $booking['check_in'], $bookings);
        $to = \array_map(static fn(array $booking): string => (string) $booking['check_out'], $bookings);
        return array('from' => \min($from), 'to' => \max($to));
    }
    /**
     * Current hotel date for the property.
     *
     * @param int $property_id Property scope.
     */
    public function local_today(int $property_id): string
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        $timezone = null === $property ? 'UTC' : (string) ($property->to_api_array()['timezone'] ?? 'UTC');
        return $this->clock->now()->setTimezone(new DateTimeZone($timezone))->format('Y-m-d');
    }
}
