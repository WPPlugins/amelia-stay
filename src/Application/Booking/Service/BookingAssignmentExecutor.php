<?php

/**
 * Transaction-aware room assignment executor.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingAssignmentResult;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\BookingAssignmentPolicy;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;
/**
 * Performs one locked assignment inside a caller-owned transaction.
 */
final class BookingAssignmentExecutor
{
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var AccommodationRepositoryInterface
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * @var AccommodationServicePeriodRepositoryInterface
     */
    private AccommodationServicePeriodRepositoryInterface $periods;
    /**
     * @var BookingRoomAssignmentAuditService
     */
    private \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit;
    /**
     * @var BookingAssignmentPolicy
     */
    private BookingAssignmentPolicy $policy;
    /**
     * @var ExternalBlockReaderInterface
     */
    private ExternalBlockReaderInterface $blocks;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface                    $bookings       Booking persistence.
     * @param AccommodationRepositoryInterface              $accommodations Physical rooms.
     * @param AccommodationServicePeriodRepositoryInterface $periods        OOO/OOS periods.
     * @param BookingRoomAssignmentAuditService             $room_audit     Room audit writer.
     * @param BookingAssignmentPolicy                       $policy         Assignment rules.
     * @param ExternalBlockReaderInterface                  $blocks Fixed-room occupancy.
     */
    public function __construct(BookingRepositoryInterface $bookings, AccommodationRepositoryInterface $accommodations, AccommodationServicePeriodRepositoryInterface $periods, \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit, BookingAssignmentPolicy $policy, ExternalBlockReaderInterface $blocks)
    {
        $this->bookings = $bookings;
        $this->accommodations = $accommodations;
        $this->periods = $periods;
        $this->room_audit = $room_audit;
        $this->policy = $policy;
        $this->blocks = $blocks;
    }
    /**
     * Lock the target rooms of a batch before the transaction's first read.
     *
     * Call it right after the transaction begins and pass the result to every `execute()` of
     * the batch: a room locked later would be checked against a stale snapshot.
     *
     * @param int                 $property_id       Property scope.
     * @param array<int,int|null> $accommodation_ids Target rooms.
     */
    public function lock_rooms(int $property_id, array $accommodation_ids): \AmeliaStay\Application\Booking\Service\RoomLocks
    {
        return \AmeliaStay\Application\Booking\Service\RoomLocks::acquire($this->periods, $property_id, $accommodation_ids);
    }
    /**
     * Lock, validate, persist, and audit one assignment.
     *
     * The target room is locked before the booking is read, unless the caller already locked
     * the rooms of its batch with `lock_rooms()`; that batch must include the target room.
     *
     * @param int            $property_id      Property scope.
     * @param int            $booking_id       Booking id.
     * @param int|null       $accommodation_id Room id or null.
     * @param ActorType      $actor_type       Audit actor category.
     * @param int|null       $actor_id         Acting user id.
     * @param string|null    $expected_version Previewed booking version.
     * @param bool           $allow_unchanged  Treat an already-achieved target as success.
     * @param RoomLocks|null $room_locks       Rooms the caller locked before its first read.
     *
     * @throws BookingException When assignment validation fails.
     * @throws LogicException When the caller's room locks were not requested for the target room.
     */
    public function execute(int $property_id, int $booking_id, ?int $accommodation_id, ActorType $actor_type, ?int $actor_id, ?string $expected_version = null, bool $allow_unchanged = \false, ?\AmeliaStay\Application\Booking\Service\RoomLocks $room_locks = null): BookingAssignmentResult
    {
        $room_locks ??= $this->lock_rooms($property_id, array($accommodation_id));
        if (null !== $accommodation_id && !$room_locks->requested($accommodation_id)) {
            // Locking it now would come after the batch's first read and check a stale snapshot.
            throw new LogicException('The target room was not locked before the transaction read anything.');
        }
        $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
        if (null === $booking) {
            throw new BookingException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        $old_accommodation_id = $booking->calendar->accommodation_id;
        if ($allow_unchanged && $old_accommodation_id === $accommodation_id) {
            return new BookingAssignmentResult($booking, array(), \false);
        }
        $this->policy->assert_mutable_booking($booking);
        $this->policy->assert_version($booking, $expected_version);
        $warnings = null !== $accommodation_id ? $this->validate_assignment($booking, $accommodation_id, $room_locks) : array();
        $booking->calendar->assign($accommodation_id);
        $booking->timestamps->updated_at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->bookings->save($booking);
        $this->room_audit->append_if_changed($booking, $old_accommodation_id, $accommodation_id, $actor_type, $actor_id);
        return new BookingAssignmentResult($booking, $warnings, \true);
    }
    /**
     * Validate room lock, scope, type, service state, and collisions.
     *
     * @param Booking   $booking          Booking being assigned.
     * @param int       $accommodation_id Physical room id.
     * @param RoomLocks $room_locks       Rooms locked before the booking was read.
     *
     * @return array<int,array<string,string>>
     *
     * @throws BookingException When assignment is invalid.
     */
    private function validate_assignment(Booking $booking, int $accommodation_id, \AmeliaStay\Application\Booking\Service\RoomLocks $room_locks): array
    {
        if (!$room_locks->holds($accommodation_id)) {
            throw new BookingException('Accommodation is invalid or inactive.', 'ameliastay_booking_invalid_accommodation', 422, array());
        }
        $accommodation = $this->accommodations->find_by_id(new EntityId($accommodation_id));
        $row = null !== $accommodation ? $accommodation->to_array() : array();
        if (null === $accommodation || (int) ($row['property_id'] ?? 0) !== $booking->property_id || (int) ($row['accommodation_type_id'] ?? 0) !== $booking->accommodation_type_id) {
            throw new BookingException('Accommodation does not belong to this booking property and type.', 'ameliastay_booking_invalid_accommodation', 422);
        }
        $blocks = $this->blocks->find_room_blocks_for_range($booking->property_id, array($accommodation_id), $booking->stay->check_in->format('Y-m-d'), $booking->stay->check_out->format('Y-m-d'));
        $evaluation = $this->policy->evaluate($this->periods->has_status_for_range($booking->property_id, $accommodation_id, ServiceStatus::OutOfOrder(), $booking->stay->check_in, $booking->stay->check_out), $this->bookings->has_assigned_overlap($booking->property_id, $accommodation_id, $booking->stay->check_in, $booking->stay->check_out, $booking->id), $this->periods->has_status_for_range($booking->property_id, $accommodation_id, ServiceStatus::OutOfService(), $booking->stay->check_in, $booking->stay->check_out), array() !== $blocks, $blocks);
        $this->policy->assert_assignable($evaluation);
        return $evaluation['warnings'];
    }
}
