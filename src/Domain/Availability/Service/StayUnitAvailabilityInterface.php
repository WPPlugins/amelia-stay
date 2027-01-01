<?php

/**
 * Units-only inventory check for a stay, serialized per accommodation type.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Answers whether a unit is free for a stay, without rates, occupancy or restrictions.
 *
 * Used where a stay was already sold and priced and only the unit is in question, such as a
 * payment that arrives after its hold ended.
 */
interface StayUnitAvailabilityInterface
{
    /**
     * Lock the accommodation type's inventory for the current transaction.
     *
     * Call it before the first non-locking read of the transaction: counts read after the lock is
     * granted then include everything committed before it.
     *
     * @param int $property_id           Property scope.
     * @param int $accommodation_type_id Accommodation type.
     */
    public function lock(int $property_id, int $accommodation_type_id): void;
    /**
     * Whether every night of the stay has a unit left.
     *
     * Counts bookings (widened by the type's buffer nights), checkout and payment holds,
     * out-of-order units and imported blocks.
     *
     * @param int               $property_id           Property scope.
     * @param int               $accommodation_type_id Accommodation type.
     * @param DateTimeImmutable $check_in              Arrival date.
     * @param DateTimeImmutable $check_out             Departure date (exclusive).
     * @param int|null          $exclude_booking_id    Booking left out of the booked counts.
     */
    public function has_free_unit(int $property_id, int $accommodation_type_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id): bool;
}
