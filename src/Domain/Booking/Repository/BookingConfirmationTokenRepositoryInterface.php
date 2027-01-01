<?php

/**
 * Storage boundary for booking confirmation token hashes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

/** The booking entity never carries the token or its hash. */
interface BookingConfirmationTokenRepositoryInterface
{
    /**
     * Assign once inside the booking creation transaction.
     *
     * @param int    $booking_id Created booking.
     * @param string $token_hash SHA-256 digest.
     * @throws \RuntimeException Unless exactly one previously unset row changed.
     */
    public function assign(int $booking_id, string $token_hash): void;
    /**
     * Find the booking, including soft-deleted rows; the caller decides eligibility.
     *
     * @param string $token_hash SHA-256 digest.
     */
    public function find_booking_id(string $token_hash): ?int;
}
