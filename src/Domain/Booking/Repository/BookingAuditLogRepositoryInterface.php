<?php

/**
 * Append-only audit log persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
/**
 * Persists and reads booking audit log entries.
 */
interface BookingAuditLogRepositoryInterface
{
    /**
     * Insert one audit row.
     *
     * @param BookingAuditLog $log Row to persist.
     */
    public function append(BookingAuditLog $log): void;
    /**
     * All rows for a booking, oldest first.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking PK.
     *
     * @return list<array<string, mixed>>
     */
    public function find_by_booking(int $property_id, int $booking_id): array;
}
