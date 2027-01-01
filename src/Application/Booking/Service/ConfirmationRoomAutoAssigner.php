<?php

/**
 * Confirmation-time room assignment inside the caller's transaction.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Exception\AccommodationNotLockableException;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAutoAssignmentReadRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\ConfirmationRoomSelector;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeZone;
/**
 * Assigns on the caller's locked aggregate after confirmation, while holding the type lock.
 */
final class ConfirmationRoomAutoAssigner
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var BookingAutoAssignmentReadRepositoryInterface
     */
    private BookingAutoAssignmentReadRepositoryInterface $read_model;
    /**
     * @var BookingAutoAssignmentCandidateEvaluator
     */
    private \AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator $evaluator;
    /**
     * @var ConfirmationRoomSelector
     */
    private ConfirmationRoomSelector $selector;
    /**
     * @var AccommodationServicePeriodRepositoryInterface
     */
    private AccommodationServicePeriodRepositoryInterface $periods;
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingRoomAssignmentAuditService
     */
    private \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface                   $properties Property settings and timezone.
     * @param BookingAutoAssignmentReadRepositoryInterface  $read_model Plain room occupancy reads.
     * @param BookingAutoAssignmentCandidateEvaluator       $evaluator Shared assignment eligibility.
     * @param ConfirmationRoomSelector                      $selector Confirmation-specific order.
     * @param AccommodationServicePeriodRepositoryInterface $periods Room lock.
     * @param BookingRepositoryInterface                    $bookings Booking persistence.
     * @param BookingRoomAssignmentAuditService             $room_audit System assignment audit.
     * @param ClockProviderInterface                        $clock Current UTC instant.
     */
    public function __construct(PropertyRepositoryInterface $properties, BookingAutoAssignmentReadRepositoryInterface $read_model, \AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator $evaluator, ConfirmationRoomSelector $selector, AccommodationServicePeriodRepositoryInterface $periods, BookingRepositoryInterface $bookings, \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit, ClockProviderInterface $clock)
    {
        $this->properties = $properties;
        $this->read_model = $read_model;
        $this->evaluator = $evaluator;
        $this->selector = $selector;
        $this->periods = $periods;
        $this->bookings = $bookings;
        $this->room_audit = $room_audit;
        $this->clock = $clock;
    }
    /**
     * Best-effort selection; unexpected failures propagate to the confirming transaction.
     *
     * All reads are plain reads. The caller must hold the type lock before its first
     * consistent read, so assignments committed while waiting are visible here.
     *
     * @param Booking $booking Caller-owned locked booking.
     */
    public function assign_if_enabled(Booking $booking): void
    {
        if ('confirmed' !== $booking->status->value() || null === $booking->id || null !== $booking->calendar->accommodation_id) {
            return;
        }
        $property = $this->properties->find_by_id(new EntityId($booking->property_id));
        if (null === $property || !$property->auto_assigns_room_on_confirmation()) {
            return;
        }
        $rooms = $this->read_model->find_rooms($booking->property_id, array($booking->accommodation_type_id));
        if (array() === $rooms) {
            return;
        }
        $eligible = $this->eligible_rooms($booking, $rooms);
        $room_id = 1 === \count($rooms) ? $eligible[0]['accommodation_id'] ?? null : $this->select_room($booking->property_id, $eligible, (string) $property->to_array()['timezone']);
        if (null !== $room_id) {
            $this->assign_room($booking, (int) $room_id);
        }
    }
    /**
     * Reuse manual/bulk rules, including fixed blocks pending removal and OOS warnings.
     *
     * @param Booking                        $booking Confirmed unassigned booking.
     * @param array<int,array<string,mixed>> $rooms Active same-type rooms.
     * @return array<int,array<string,mixed>>
     */
    private function eligible_rooms(Booking $booking, array $rooms): array
    {
        $room_ids = \array_map(static fn(array $room): int => (int) $room['accommodation_id'], $rooms);
        $from = $booking->stay->check_in->format('Y-m-d');
        $to = $booking->stay->check_out->format('Y-m-d');
        $options = $this->evaluator->rank_options(array('accommodation_type_id' => $booking->accommodation_type_id, 'check_in' => $from, 'check_out' => $to), $rooms, $this->evaluator->index_by_accommodation($this->read_model->find_assigned_stays($booking->property_id, $room_ids, $from, $to)), $this->evaluator->index_by_accommodation($this->read_model->find_service_periods($booking->property_id, $room_ids, $from, $to)), array(), $this->evaluator->index_by_accommodation($this->read_model->find_external_blocks($booking->property_id, $room_ids, $from, $to)));
        return \array_values(\array_filter($options, static fn(array $room): bool => \true === $room['auto_assignable']));
    }
    /**
     * Select by upcoming stays and natural room number in the property's timezone.
     *
     * @param int                            $property_id Property scope.
     * @param array<int,array<string,mixed>> $eligible Eligible rooms.
     * @param string                         $timezone Property timezone.
     * @return int|null
     */
    private function select_room(int $property_id, array $eligible, string $timezone): ?int
    {
        if (array() === $eligible) {
            return null;
        }
        $room_ids = \array_map(static fn(array $room): int => (int) $room['accommodation_id'], $eligible);
        $today = $this->clock->now()->setTimezone(new DateTimeZone($timezone))->format('Y-m-d');
        $counts = $this->read_model->count_upcoming_stays($property_id, $room_ids, $today);
        return $this->selector->select(\array_map(static fn(array $room): array => array('accommodation_id' => (int) $room['accommodation_id'], 'accommodation_number' => (string) $room['accommodation_number'], 'upcoming_bookings' => $counts[(int) $room['accommodation_id']] ?? 0), $eligible));
    }
    /**
     * Keep the caller's aggregate and its version current and append a System audit.
     *
     * @param Booking $booking Caller-owned locked aggregate.
     * @param int     $room_id Eligible room.
     */
    private function assign_room(Booking $booking, int $room_id): void
    {
        try {
            $this->periods->lock_accommodation($booking->property_id, $room_id);
        } catch (AccommodationNotLockableException $exception) {
            return;
        }
        $booking->calendar->assign($room_id);
        $booking->timestamps->updated_at = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));
        $persisted = $this->bookings->save($booking);
        $booking->timestamps->updated_at = $persisted->timestamps->updated_at;
        $this->room_audit->append_if_changed($booking, null, $room_id, ActorType::system(), null);
    }
}
