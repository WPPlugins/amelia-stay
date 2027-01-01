<?php

/**
 * Booking obligation persistence port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Entity\BookingObligation;
/**
 * Append-only store of what guests owe on cancelled and no-show bookings and of the
 * balance adjustments that reduce what any booking owes.
 */
interface BookingObligationRepositoryInterface
{
    /**
     * Insert an obligation; a second fee for the same booking, or a second adjustment
     * for the same submission, fails.
     *
     * Callers run this inside their own transaction.
     *
     * @param BookingObligation $obligation New obligation (id null).
     *
     * @return BookingObligation The persisted obligation with id and creation time.
     *
     * @throws \RuntimeException When the insert fails, including a duplicate key.
     */
    public function add(BookingObligation $obligation): BookingObligation;
    /**
     * Find the fee recorded for a booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws \RuntimeException When the query fails.
     */
    public function find_fee(int $property_id, int $booking_id): ?BookingObligation;
    /**
     * Find an obligation by its unique key, for replaying a repeated submission.
     *
     * @param string $idempotency_key Key as {@see BookingObligation::idempotency_key()} builds it.
     *
     * @throws \RuntimeException When the query fails.
     */
    public function find_by_idempotency_key(string $idempotency_key): ?BookingObligation;
    /**
     * Balance adjustments of one booking, newest first.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @return list<BookingObligation>
     *
     * @throws \RuntimeException When the query fails.
     */
    public function find_adjustments(int $property_id, int $booking_id): array;
    /**
     * Total fees owed on one booking; adjustments are not counted.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws \RuntimeException When the query fails.
     */
    public function sum_fees_for_booking(int $property_id, int $booking_id): int;
    /**
     * Total balance adjustments recorded on one booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws \RuntimeException When the query fails.
     */
    public function sum_adjustments_for_booking(int $property_id, int $booking_id): int;
}
