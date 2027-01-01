<?php

/**
 * Decides whether a booking that waits for an online payment still has a unit.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
/**
 * The one gate every path that confirms a pending booking goes through.
 *
 * Usage inside one transaction: `lock_for()` first, before any plain read, then lock the
 * booking row, then `locked_type_of()` and, when it holds, `inventory_for()`. That order is
 * the same for every caller, and it lets the inventory counts see everything committed before
 * the lock was granted.
 */
final class CaptureInventoryGate
{
    /**
     * @var StayUnitAvailabilityInterface
     */
    private StayUnitAvailabilityInterface $units;
    /**
     * @var BookingLockRepositoryInterface
     */
    private BookingLockRepositoryInterface $holds;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param StayUnitAvailabilityInterface  $units Type lock and units-only inventory check.
     * @param BookingLockRepositoryInterface $holds Payment holds.
     * @param ClockProviderInterface         $clock Current instant, the same clock inventory reads holds with.
     */
    public function __construct(StayUnitAvailabilityInterface $units, BookingLockRepositoryInterface $holds, ClockProviderInterface $clock)
    {
        $this->units = $units;
        $this->holds = $holds;
        $this->clock = $clock;
    }
    /**
     * Lock the accommodation type of a booking a capture could confirm.
     *
     * @param Booking|null $candidate Booking as read before the transaction started.
     *
     * @return bool Whether the type lock was taken (pending and tentative bookings only).
     */
    public function lock_for(?Booking $candidate): bool
    {
        if (null === $candidate || !$this->awaits_confirmation($candidate)) {
            return \false;
        }
        $this->units->lock($candidate->property_id, $candidate->accommodation_type_id);
        return \true;
    }
    /**
     * Whether the lock taken for the booking as read before the transaction covers it as locked.
     *
     * Staff can move a tentative booking to another accommodation type between the two reads.
     * The inventory of the new type is then not locked by this transaction and must not be judged.
     *
     * @param Booking|null $candidate Booking as read before the transaction started.
     * @param Booking      $locked    Booking read under its row lock.
     */
    public function locked_type_of(?Booking $candidate, Booking $locked): bool
    {
        return null !== $candidate && $this->awaits_confirmation($candidate) && $candidate->property_id === $locked->property_id && $candidate->accommodation_type_id === $locked->accommodation_type_id;
    }
    /**
     * Whether a booking is in a state a capture confirms.
     *
     * @param Booking $booking Booking.
     */
    public function awaits_confirmation(Booking $booking): bool
    {
        return BookingStatus::Pending() === $booking->status || BookingStatus::Tentative() === $booking->status;
    }
    /**
     * What holds the unit of a locked booking. Call after `lock_for()` returned true.
     *
     * A pending booking with a live payment hold keeps its unit. Any other booking is counted
     * like a new sale of its own stay: bookings, holds, out-of-order units and imported blocks,
     * with the type's buffer nights, and without the booking itself.
     *
     * @param Booking $locked Booking read under its row lock.
     */
    public function inventory_for(Booking $locked): \AmeliaStay\Application\Payment\Service\CaptureInventory
    {
        // The clock is read here, after the type lock was granted, so the hold is judged at
        // the same instant the inventory counts are.
        if (BookingStatus::Pending() === $locked->status && $this->holds->has_live_payment_hold((int) $locked->id, $this->clock->now())) {
            return \AmeliaStay\Application\Payment\Service\CaptureInventory::Held();
        }
        $free = $this->units->has_free_unit($locked->property_id, $locked->accommodation_type_id, $locked->stay->check_in, $locked->stay->check_out, (int) $locked->id);
        return $free ? \AmeliaStay\Application\Payment\Service\CaptureInventory::Free() : \AmeliaStay\Application\Payment\Service\CaptureInventory::Taken();
    }
}
