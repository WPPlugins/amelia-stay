<?php

/**
 * Room lock taken before a check-in reads anything.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Exception\AccommodationNotLockableException;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Exception\BookingException;
/**
 * The room a check-in locks before the first consistent read of its transaction.
 *
 * Loading the booking reads its items, which fixes the snapshot the room checks read (an
 * out-of-order period committed while the check-in waited would be missed). Every other room
 * writer (assignment, Calendar move, booking edit) also locks the room before the booking row,
 * so locking it after the row could deadlock with them (AMST-322).
 *
 * The room is chosen from the booking as read before the transaction began. Once the booking row
 * is locked, `assert_covers()` checks that the booking is still in that room. A failed lock (lock
 * wait timeout, deadlock) propagates.
 */
final class CheckInRoomLock
{
    /**
     * Lock the room of the booking as read before the transaction; call it right after `begin()`.
     *
     * @param AccommodationServicePeriodRepositoryInterface $periods     Room lock port.
     * @param int                                           $property_id Property scope.
     * @param Booking|null                                  $candidate   Booking read before the transaction; null when it was not found.
     */
    public static function acquire(AccommodationServicePeriodRepositoryInterface $periods, int $property_id, ?Booking $candidate): \AmeliaStay\Application\Booking\Service\RoomLocks
    {
        $room = null !== $candidate && $candidate->property_id === $property_id ? $candidate->calendar->accommodation_id : null;
        return \AmeliaStay\Application\Booking\Service\RoomLocks::acquire($periods, $property_id, array($room));
    }
    /**
     * Require the locked booking to be in the room locked for its check-in.
     *
     * @param RoomLocks $room_locks Rooms locked before the booking was read.
     * @param Booking   $booking    Booking whose row is locked.
     *
     * @throws BookingException When another request moved or assigned the booking before the locks
     *                          were granted: locking its room now would come after the booking row.
     * @throws AccommodationNotLockableException When the room is missing or inactive, as before.
     */
    public static function assert_covers(\AmeliaStay\Application\Booking\Service\RoomLocks $room_locks, Booking $booking): void
    {
        $room = $booking->calendar->accommodation_id;
        if (null === $room) {
            return;
        }
        if (!$room_locks->requested($room)) {
            throw new BookingException('The booking changed while it was being checked in. Reload it and try again.', 'ameliastay_booking_transition_stale', 409);
        }
        if (!$room_locks->holds($room)) {
            throw new AccommodationNotLockableException('Accommodation not found or inactive.');
        }
    }
}
