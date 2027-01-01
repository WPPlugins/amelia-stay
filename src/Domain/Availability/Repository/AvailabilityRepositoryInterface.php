<?php

/**
 * Read-only inventory port for the availability engine.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Repository;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * All date parameters are date-only (UTC midnight) for SQL DATE columns.
 */
interface AvailabilityRepositoryInterface
{
    /**
     * Active accommodations. Date-ranged OOO periods are deducted separately.
     *
     * @param int      $property_id  Property id.
     * @param int      $accommodation_type_id Accommodation type id.
     * @param int|null $accommodation_id Optional physical room scope.
     */
    public function count_active_accommodations(int $property_id, int $accommodation_type_id, ?int $accommodation_id = null): int;
    /**
     * Batch booked counts for each calendar date in [from, to] inclusive.
     *
     * @param int               $property_id          Property id.
     * @param int               $accommodation_type_id         Accommodation type id.
     * @param DateTimeImmutable $from                 First day (inclusive).
     * @param DateTimeImmutable $to                   Last day (inclusive).
     * @param int               $buffer_nights_before Nights blocked before arrival of existing bookings.
     * @param int               $buffer_nights_after  Nights blocked after departure of existing bookings.
     * @param int|null          $exclude_booking_id   Booking id to omit from counts (modify flow).
     * @param int|null          $accommodation_id Optional physical room scope.
     *
     * @return array<string, int> Y-m-d => count.
     */
    public function count_booked_accommodations_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, int $buffer_nights_before, int $buffer_nights_after, ?int $exclude_booking_id = null, ?int $accommodation_id = null): array;
    /**
     * Batch locked counts for each calendar date in [from, to] inclusive.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable $from         First day (inclusive).
     * @param DateTimeImmutable $to           Last day (inclusive).
     * @param DateTimeImmutable $now          Current instant for lock expiry.
     *
     * @return array<string, int> Y-m-d => count.
     */
    public function count_locked_accommodations_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $now): array;
    /**
     * Batch hard-blocked room counts for each calendar date in [from, to] inclusive.
     *
     * @param int               $property_id          Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable $from                 First day (inclusive).
     * @param DateTimeImmutable $to                   Last day (inclusive).
     * @param int|null          $accommodation_id Optional physical room scope.
     *
     * @return array<string, int> Y-m-d => distinct OOO accommodation count.
     */
    public function count_out_of_order_accommodations_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $accommodation_id = null): array;
    /**
     * Blocks consuming one accommodation-type unit per night in [from, to] inclusive.
     *
     * Blocks are half-open [external_check_in, external_check_out) rows without buffers;
     * a block of the type and a block of one room both use one unit.
     *
     * @param int               $property_id           Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable $from                  First day (inclusive).
     * @param DateTimeImmutable $to                    Last day (inclusive).
     * @param int|null          $accommodation_id Optional physical room scope.
     *
     * @return array<string, int> Y-m-d => block count.
     */
    public function count_external_blocks_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $accommodation_id = null): array;
    /**
     * Lock physical accommodation rows for update (caller must be inside a DB transaction).
     *
     * @param int $property_id  Property id.
     * @param int $accommodation_type_id Accommodation type id.
     */
    public function lock_accommodations_for_update(int $property_id, int $accommodation_type_id): void;
}
