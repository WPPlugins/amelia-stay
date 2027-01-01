<?php

/**
 * Repository interface for Booking aggregate persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use DateTimeImmutable;
use RuntimeException;
/**
 * Defines the persistence contract for Booking aggregates.
 */
interface BookingRepositoryInterface
{
    /**
     * Find a booking by its primary key.
     *
     * @param int $id Booking PK.
     *
     * @return Booking|null Null when no matching row exists.
     */
    public function find_by_id(int $id): ?Booking;
    /**
     * Find a booking row with SELECT … FOR UPDATE (caller must hold a transaction).
     *
     * @param int $property_id Property scope.
     * @param int $id          Booking PK.
     *
     * @return Booking|null Null when missing.
     */
    public function find_by_id_for_update(int $property_id, int $id): ?Booking;
    /**
     * Find a booking by its human-readable booking number.
     *
     * @param string $booking_number Format AS-YYYYMMDD-NNN.
     *
     * @return Booking|null Null when no matching row exists.
     */
    public function find_by_booking_number(string $booking_number): ?Booking;
    /**
     * Insert or update a booking and its items.
     *
     * @param Booking $booking Aggregate root to persist.
     *
     * @return Booking The persisted booking (PK populated on insert).
     *
     * @throws RuntimeException On database failure.
     */
    public function save(Booking $booking): Booking;
    /**
     * Soft-delete a committed checkout whose payment could not be initiated.
     *
     * @param Booking $booking Persisted booking in its property scope.
     */
    public function discard(Booking $booking): void;
    /**
     * Restore a discarded booking for financial reconciliation, cancelling pending rows.
     *
     * @param int $property_id Owning property.
     * @param int $booking_id Discarded booking ID.
     * @return Booking|null Restored booking, or null when no deleted row matches.
     */
    public function restore_discarded_as_cancelled(int $property_id, int $booking_id): ?Booking;
    /**
     * Read a discarded booking without restoring it.
     *
     * @param int $property_id Owning property.
     * @param int $booking_id Discarded booking ID.
     * @return Booking|null Discarded booking, or null when no deleted row matches.
     */
    public function find_discarded(int $property_id, int $booking_id): ?Booking;
    /**
     * Search bookings with pagination.
     *
     * @param BookingSearchCriteria $criteria Filtering and pagination params.
     *
     * @return BookingSearchPage One page of results.
     */
    public function search(\AmeliaStay\Domain\Booking\Repository\BookingSearchCriteria $criteria): \AmeliaStay\Domain\Booking\Repository\BookingSearchPage;
    /**
     * Remove the coupon of a booking: its id, code, discount and snapshot together.
     *
     * @param int $booking_id  Booking id.
     * @param int $property_id Property scope.
     */
    public function clear_coupon_application(int $booking_id, int $property_id): void;
    /**
     * Remove the length-of-stay discount of a booking: its amount and snapshot together. The
     * gross booking items stay.
     *
     * @param int $booking_id  Booking id.
     * @param int $property_id Property scope.
     * @throws RuntimeException On database failure or missing scoped booking.
     */
    public function clear_los_discount(int $booking_id, int $property_id): void;
    /**
     * Whether another active booking is assigned to the room for an overlapping stay.
     *
     * @param int               $property_id       Property scope.
     * @param int               $accommodation_id  Physical room id.
     * @param DateTimeImmutable $check_in          Inclusive arrival.
     * @param DateTimeImmutable $check_out         Exclusive departure.
     * @param int|null          $exclude_booking_id Booking id excluded from collision checks.
     */
    public function has_assigned_overlap(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id = null): bool;
    /**
     * Active bookings assigned to the same room and overlapping a stay.
     *
     * @param int               $property_id       Property scope.
     * @param int               $accommodation_id  Physical room id.
     * @param DateTimeImmutable $check_in          Inclusive arrival.
     * @param DateTimeImmutable $check_out         Exclusive departure.
     * @param int|null          $exclude_booking_id Booking id excluded from results.
     *
     * @return Booking[]
     */
    public function find_assigned_overlaps(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id = null): array;
}
