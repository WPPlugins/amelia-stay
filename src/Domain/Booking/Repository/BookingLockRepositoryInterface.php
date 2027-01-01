<?php

/**
 * Repository interface for temporary booking locks.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use RuntimeException;
/**
 * Persistence contract for the holds that keep a unit taken during checkout.
 *
 * A row without a booking is a session hold (between initiate and confirm). A row with a
 * booking is the payment hold of a pending booking (between confirm and the payment outcome).
 */
interface BookingLockRepositoryInterface
{
    /**
     * Insert a new lock row.
     *
     * @param int               $property_id   Property scope.
     * @param int               $accommodation_type_id  Accommodation type being held.
     * @param DateTimeImmutable $check_in      Arrival date.
     * @param DateTimeImmutable $check_out     Departure date.
     * @param string            $session_token Unique checkout session id.
     * @param DateTimeImmutable $expires_at    Lock expiry.
     * @param int|null          $booking_id    Pending booking the hold belongs to; null for a session hold.
     * @param int|null          $rate_plan_id  Quoted plan of a session hold; null for a payment hold.
     *
     * @return int Inserted row id.
     *
     * @throws RuntimeException On database failure.
     */
    public function create_lock(int $property_id, int $accommodation_type_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, string $session_token, DateTimeImmutable $expires_at, ?int $booking_id = null, ?int $rate_plan_id = null): int;
    /**
     * Find a lock row by session token, of either kind.
     *
     * @param string $token Session token.
     *
     * @return array<string, mixed>|null Row or null.
     */
    public function find_by_session_token(string $token): ?array;
    /**
     * Find and lock a session hold by its token within an active transaction.
     *
     * Locks the row, and only that row, so that validating and then consuming it is atomic
     * and other sessions can still open their holds. A payment hold is never returned: a
     * token whose hold already belongs to a booking cannot confirm again.
     *
     * @param string $token Session token.
     *
     * @return array<string, mixed>|null Row or null.
     */
    public function find_by_session_token_for_update(string $token): ?array;
    /**
     * Whether a booking has an unexpired payment hold.
     *
     * A plain read: the caller holds the booking row and knows its status.
     *
     * @param int               $booking_id Booking primary key.
     * @param DateTimeImmutable $now        Current instant.
     *
     * @throws RuntimeException On database failure.
     */
    public function has_live_payment_hold(int $booking_id, DateTimeImmutable $now): bool;
    /**
     * Latest live payment-hold expiry, in UTC.
     *
     * @param int               $booking_id Booking identity.
     * @param DateTimeImmutable $now Current instant.
     * @throws RuntimeException On database failure.
     */
    public function find_payment_hold_expiry(int $booking_id, DateTimeImmutable $now): ?DateTimeImmutable;
    /**
     * Delete the session hold of a token. A payment hold opened from the token stays.
     *
     * @param string $token Session token.
     *
     * @throws RuntimeException On database failure.
     */
    public function delete_by_session_token(string $token): void;
    /**
     * Delete the payment hold of a booking that was opened from a token.
     *
     * Only rows that carry both the token and the booking are deleted.
     *
     * @param string $token      Session token the payment hold carries.
     * @param int    $booking_id Pending booking the payment hold belongs to.
     *
     * @throws RuntimeException On database failure.
     */
    public function delete_payment_hold(string $token, int $booking_id): void;
    /**
     * Delete all expired locks.
     *
     * @return int Number of rows deleted.
     */
    public function delete_expired(): int;
}
