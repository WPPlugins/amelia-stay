<?php

/**
 * Physical-room validation for atomic calendar booking changes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\BookingAssignmentPolicy;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
/**
 * Locks and validates a complete calendar target: the accommodation type a stay change is checked
 * against, and the physical room.
 *
 * Lock order inside one transaction: `lock_type()`, then `lock_target()`, then the booking row.
 * The type lock locks the rows of the type's rooms, so the target room of that type is already
 * held when `lock_target()` locks it; every writer then takes rooms before the booking row.
 */
final class BookingCalendarTargetValidator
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
    private AccommodationServicePeriodRepositoryInterface $service_periods;
    /**
     * @var ExternalBlockReaderInterface
     */
    private ExternalBlockReaderInterface $blocks;
    /**
     * @var StayUnitAvailabilityInterface
     */
    private StayUnitAvailabilityInterface $units;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface                    $bookings Bookings.
     * @param AccommodationRepositoryInterface              $accommodations Physical rooms.
     * @param AccommodationServicePeriodRepositoryInterface $service_periods Operational room periods.
     * @param ExternalBlockReaderInterface                  $blocks Fixed-room occupancy.
     * @param StayUnitAvailabilityInterface                 $units Accommodation-type lock.
     * @param BookingAssignmentPolicy|null                  $assignment_policy Shared assignment rules.
     */
    public function __construct(BookingRepositoryInterface $bookings, AccommodationRepositoryInterface $accommodations, AccommodationServicePeriodRepositoryInterface $service_periods, ExternalBlockReaderInterface $blocks, StayUnitAvailabilityInterface $units, ?BookingAssignmentPolicy $assignment_policy = null)
    {
        $this->bookings = $bookings;
        $this->accommodations = $accommodations;
        $this->service_periods = $service_periods;
        $this->blocks = $blocks;
        $this->units = $units;
        $this->assignment_policy = $assignment_policy ?? new BookingAssignmentPolicy();
    }
    /**
     * Shared room-target rules.
     *
     * @var BookingAssignmentPolicy
     */
    private BookingAssignmentPolicy $assignment_policy;
    /**
     * Read the booking before the transaction begins, to choose the type a change locks.
     *
     * Call it before `begin()`: inside the transaction this plain read would fix the snapshot.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking identifier.
     *
     * @return Booking|null Null when the booking is missing or belongs to another property.
     */
    public function booking_before_locks(int $property_id, int $booking_id): ?Booking
    {
        $booking = $this->bookings->find_by_id($booking_id);
        return null !== $booking && $booking->property_id === $property_id ? $booking : null;
    }
    /**
     * Lock the inventory a stay change is checked against; call it right after `begin()`.
     *
     * Loading the booking reads its items, which fixes the snapshot the availability check
     * counts bookings in. Pass null for a change that keeps the stay and the type: it changes
     * no inventory, and a room-only move must not wait for the whole type.
     *
     * @param int      $property_id           Property scope.
     * @param int|null $accommodation_type_id Target type of a stay change; null for none.
     */
    public function lock_type(int $property_id, ?int $accommodation_type_id): \AmeliaStay\Application\Booking\Service\StayTypeLock
    {
        return \AmeliaStay\Application\Booking\Service\StayTypeLock::acquire($this->units, $property_id, $accommodation_type_id);
    }
    /**
     * Require the type lock to cover the change as it applies to the locked booking.
     *
     * The locked type was chosen from the booking as read before the transaction. When another
     * request changed the booking before the locks were granted, the change is stale: checking
     * it against inventory this transaction does not hold could sell a unit twice.
     *
     * @param StayTypeLock $type_lock             Type locked after `begin()`.
     * @param int|null     $accommodation_type_id Type the change of the locked booking is checked against; null for none.
     *
     * @throws BookingException When that type is not locked.
     */
    public function assert_type_locked(\AmeliaStay\Application\Booking\Service\StayTypeLock $type_lock, ?int $accommodation_type_id): void
    {
        if (null !== $accommodation_type_id && !$type_lock->holds($accommodation_type_id)) {
            throw $this->stale_change();
        }
    }
    /**
     * Lock the target room before the transaction's first read; call it right after `lock_type()`.
     *
     * Loading the booking reads its items, which fixes the snapshot the overlap check reads.
     *
     * @param int      $property_id             Property scope.
     * @param int|null $target_accommodation_id Optional target room.
     */
    public function lock_target(int $property_id, ?int $target_accommodation_id): \AmeliaStay\Application\Booking\Service\RoomLocks
    {
        return \AmeliaStay\Application\Booking\Service\RoomLocks::acquire($this->service_periods, $property_id, array($target_accommodation_id));
    }
    /**
     * Validate a physical-room target locked by `lock_target()`.
     *
     * @param Booking             $booking Booking being changed.
     * @param int                 $property_id Property scope.
     * @param array<string,mixed> $plan Normalized change plan.
     * @param int|null            $target_accommodation_id Optional target room.
     * @param RoomLocks           $room_locks Rooms locked before the booking was read.
     *
     * @return array<int,array{code:string,message:string}>
     * @throws BookingException When the target room is invalid or unavailable.
     */
    public function validate(Booking $booking, int $property_id, array $plan, ?int $target_accommodation_id, \AmeliaStay\Application\Booking\Service\RoomLocks $room_locks): array
    {
        if (null === $target_accommodation_id) {
            return array();
        }
        if (!$room_locks->holds($target_accommodation_id)) {
            throw new BookingException('Invalid target accommodation.', 'ameliastay_booking_invalid_accommodation', 422);
        }
        $accommodation = $this->accommodations->find_by_id(new EntityId($target_accommodation_id));
        $row = null !== $accommodation ? $accommodation->to_array() : array();
        if (null === $accommodation || (int) ($row['property_id'] ?? 0) !== $property_id || (int) ($row['accommodation_type_id'] ?? 0) !== (int) $plan['new_rt']) {
            throw new BookingException('Invalid target accommodation.', 'ameliastay_booking_invalid_accommodation', 422);
        }
        $blocks = $this->blocks->find_room_blocks_for_range($property_id, array($target_accommodation_id), $plan['new_in']->format('Y-m-d'), $plan['new_out']->format('Y-m-d'));
        $evaluation = $this->assignment_policy->evaluate($this->service_periods->has_status_for_range($property_id, $target_accommodation_id, ServiceStatus::OutOfOrder(), $plan['new_in'], $plan['new_out']), $this->bookings->has_assigned_overlap($property_id, $target_accommodation_id, $plan['new_in'], $plan['new_out'], $booking->id), $this->service_periods->has_status_for_range($property_id, $target_accommodation_id, ServiceStatus::OutOfService(), $plan['new_in'], $plan['new_out']), array() !== $blocks, $blocks);
        $this->assignment_policy->assert_assignable($evaluation);
        return $evaluation['warnings'];
    }
    /**
     * Reject historical and pending bookings from calendar mutation endpoints.
     *
     * @param Booking $booking Booking being changed.
     *
     * @throws BookingException When lifecycle state is immutable on the calendar.
     */
    public function assert_mutable_booking(Booking $booking): void
    {
        if (\in_array($booking->status, array(BookingStatus::Tentative(), BookingStatus::Confirmed(), BookingStatus::CheckedIn()), \true)) {
            return;
        }
        throw new BookingException('This booking status cannot be moved or resized.', 'ameliastay_calendar_booking_status_locked', 409);
    }
    /**
     * Keep the factual arrival date locked after check-in.
     *
     * @param Booking           $booking Booking being changed.
     * @param DateTimeImmutable $new_check_in Requested check-in instant.
     *
     * @throws BookingException When a checked-in arrival date changes.
     */
    public function assert_checked_in_start(Booking $booking, DateTimeImmutable $new_check_in): void
    {
        if (BookingStatus::CheckedIn() === $booking->status && $new_check_in->getTimestamp() !== $booking->stay->check_in->getTimestamp()) {
            throw new BookingException('The check-in date of a checked-in booking cannot be changed.', 'ameliastay_calendar_checked_in_start_locked', 409);
        }
    }
    /**
     * Require the locked booking to match the previewed version.
     *
     * @param Booking     $booking Locked booking.
     * @param string|null $expected_version Previewed updated timestamp.
     *
     * @throws BookingException When another request changed the booking.
     */
    public function assert_version(Booking $booking, ?string $expected_version): void
    {
        $current_version = $booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z');
        if (null !== $expected_version && $expected_version !== $current_version) {
            throw $this->stale_change();
        }
    }
    /** Another request changed the booking after the change was previewed or read. */
    private function stale_change(): BookingException
    {
        return new BookingException('The booking changed after preview. Review the latest calendar state.', 'ameliastay_calendar_change_stale', 409);
    }
    /**
     * Decide whether a booking calendar change needs explicit staff confirmation.
     *
     * @param Booking                         $booking Booking being changed.
     * @param string                          $check_in_ymd Requested local check-in.
     * @param string                          $check_out_ymd Requested local check-out.
     * @param int                             $accommodation_type_id Requested accommodation type.
     * @param array<int,array<string,string>> $warnings Target warnings.
     */
    public function requires_confirmation(Booking $booking, string $check_in_ymd, string $check_out_ymd, int $accommodation_type_id, array $warnings): bool
    {
        return $check_in_ymd !== $booking->stay->check_in->format('Y-m-d') || $check_out_ymd !== $booking->stay->check_out->format('Y-m-d') || $accommodation_type_id !== $booking->accommodation_type_id || 'checked_in' === $booking->status->value() || array() !== $warnings;
    }
}
