<?php

/**
 * Accommodation-type lock taken before a stay change reads anything.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
/**
 * The accommodation type a stay change locked before the first consistent read of its transaction.
 *
 * A change of dates or type is checked against the inventory of its target type. Under InnoDB
 * REPEATABLE READ the first plain read fixes what the transaction sees. Loading the booking is
 * such a read, so a type lock taken only by the availability check after it would let the count
 * miss a booking another transaction confirmed while this one waited for the type (AMST-236).
 *
 * The type is chosen from the booking as read before the transaction began. Once the booking row
 * is locked, the caller checks with `holds()` that it is still the type the change is checked
 * against. A failed lock (lock wait timeout, deadlock) propagates.
 */
final class StayTypeLock
{
    /**
     * @var int|null
     */
    private ?int $accommodation_type_id;
    /**
     * Constructor.
     *
     * @param int|null $accommodation_type_id Locked accommodation type; null when none is locked.
     */
    private function __construct(?int $accommodation_type_id)
    {
        $this->accommodation_type_id = $accommodation_type_id;
    }
    /**
     * Type a change of a booking's dates or type is checked against.
     *
     * A null date or type keeps the booking's own. A change that keeps both needs no type lock:
     * it changes no inventory, and a room-only move must not wait for the whole type.
     *
     * @param Booking|null $booking               Booking to change; null when it was not found.
     * @param string|null  $check_in_ymd          Requested arrival (Y-m-d), or null to keep it.
     * @param string|null  $check_out_ymd         Requested departure (Y-m-d), or null to keep it.
     * @param int|null     $accommodation_type_id Requested type, or null to keep it.
     *
     * @return int|null Target type of a change of dates or type; null for any other change.
     */
    public static function type_to_lock(?Booking $booking, ?string $check_in_ymd, ?string $check_out_ymd, ?int $accommodation_type_id): ?int
    {
        if (null === $booking) {
            return null;
        }
        $current = array($booking->stay->check_in->format('Y-m-d'), $booking->stay->check_out->format('Y-m-d'), $booking->accommodation_type_id);
        $target = array($check_in_ymd ?? $current[0], $check_out_ymd ?? $current[1], $accommodation_type_id ?? $current[2]);
        return $current === $target ? null : $target[2];
    }
    /**
     * Lock the inventory of an accommodation type: the rows of its active rooms.
     *
     * @param StayUnitAvailabilityInterface $units                 Type lock port.
     * @param int                           $property_id           Property scope.
     * @param int|null                      $accommodation_type_id Accommodation type; null locks nothing.
     */
    public static function acquire(StayUnitAvailabilityInterface $units, int $property_id, ?int $accommodation_type_id): self
    {
        if (null === $accommodation_type_id || $property_id < 1 || $accommodation_type_id < 1) {
            return new self(null);
        }
        $units->lock($property_id, $accommodation_type_id);
        return new self($accommodation_type_id);
    }
    /**
     * Whether this transaction holds the lock of an accommodation type.
     *
     * @param int $accommodation_type_id Accommodation type.
     */
    public function holds(int $accommodation_type_id): bool
    {
        return null !== $this->accommodation_type_id && $this->accommodation_type_id === $accommodation_type_id;
    }
}
