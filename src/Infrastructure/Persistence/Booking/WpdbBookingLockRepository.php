<?php

/**
 * Booking lock persistence via $wpdb.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
/**
 * CRUD for `amst_booking_locks` rows used during the checkout session.
 */
final class WpdbBookingLockRepository implements BookingLockRepositoryInterface
{
    /**
     * WordPress DB abstraction (global `$wpdb` or test stub).
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully-qualified table name.
     *
     * @var string
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object|null $database Database connection; the global `$wpdb` when null.
     */
    public function __construct(?object $database = null)
    {
        global $wpdb;
        $this->wpdb = $database ?? $wpdb;
        $this->table = $this->wpdb->prefix . 'amst_booking_locks';
    }
    /**
     * Insert a new lock row.
     *
     * @param int               $property_id   Property scope.
     * @param int               $accommodation_type_id  Accommodation type being held.
     * @param DateTimeImmutable $check_in      Arrival.
     * @param DateTimeImmutable $check_out     Departure.
     * @param string            $session_token Unique checkout session id.
     * @param DateTimeImmutable $expires_at    Lock expiry.
     * @param int|null          $booking_id    Pending booking the hold belongs to; null for a session hold.
     * @param int|null          $rate_plan_id  Quoted plan of a session hold; null for a payment hold.
     *
     * @return int Inserted row id.
     *
     * @throws RuntimeException On database failure.
     */
    public function create_lock(int $property_id, int $accommodation_type_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, string $session_token, DateTimeImmutable $expires_at, ?int $booking_id = null, ?int $rate_plan_id = null): int
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->insert($this->table, array('property_id' => $property_id, 'accommodation_type_id' => $accommodation_type_id, 'check_in' => $check_in->format('Y-m-d'), 'check_out' => $check_out->format('Y-m-d'), 'session_token' => $session_token, 'expires_at' => $expires_at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'), 'created_at' => \gmdate('Y-m-d H:i:s'), 'booking_id' => $booking_id, 'rate_plan_id' => $rate_plan_id), array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d'));
        if (\false === $result) {
            throw new RuntimeException(\esc_html(\sprintf('Failed to insert booking lock (property=%d, accommodation_type=%d): %s', $property_id, $accommodation_type_id, (string) $wpdb->last_error)));
        }
        return (int) $wpdb->insert_id;
    }
    /**
     * Find a lock row by session token, of either kind.
     *
     * @param string $token Session token.
     *
     * @return array<string, mixed>|null Row or null.
     */
    public function find_by_session_token(string $token): ?array
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE session_token = %s LIMIT 1', $this->table, $token), \ARRAY_A);
        return \is_array($row) ? $row : null;
    }
    /**
     * Find and lock a session hold by its token within an active transaction.
     *
     * The row is found by its token with a plain read and locked by its primary key. A locking
     * read through the token index would also lock the gaps around the token, and the payment
     * hold another checkout inserts next to it would wait for this transaction: two checkouts
     * could then wait for each other. Payment holds (rows with a booking) are left out, so a
     * used token cannot confirm again.
     *
     * @param string $token Session token.
     *
     * @return array<string, mixed>|null Row or null.
     */
    public function find_by_session_token_for_update(string $token): ?array
    {
        $wpdb = $this->wpdb;
        $id = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE session_token = %s AND booking_id IS NULL ORDER BY id ASC LIMIT 1', $this->table, $token));
        if (null === $id) {
            return null;
        }
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND session_token = %s AND booking_id IS NULL FOR UPDATE', $this->table, (int) $id, $token), \ARRAY_A);
        return \is_array($row) ? $row : null;
    }
    /**
     * Whether a booking has an unexpired payment hold.
     *
     * @param int               $booking_id Booking primary key.
     * @param DateTimeImmutable $now        Current instant.
     *
     * @throws RuntimeException On database failure, so a failed read never passes as "no hold".
     */
    public function has_live_payment_hold(int $booking_id, DateTimeImmutable $now): bool
    {
        $wpdb = $this->wpdb;
        $held = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE booking_id = %d AND expires_at > %s', $this->table, $booking_id, $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')));
        if (null === $held || '' !== (string) $wpdb->last_error) {
            throw new RuntimeException(\esc_html(\sprintf('Failed to read the payment hold: %s', (string) $wpdb->last_error)));
        }
        return (int) $held > 0;
    }
    /**
     * Latest live payment-hold expiry, in UTC.
     *
     * @param int               $booking_id Booking identity.
     * @param DateTimeImmutable $now Current instant.
     * @throws RuntimeException On database failure.
     */
    public function find_payment_hold_expiry(int $booking_id, DateTimeImmutable $now): ?DateTimeImmutable
    {
        $wpdb = $this->wpdb;
        $expiry = $wpdb->get_var($wpdb->prepare('SELECT MAX(expires_at) FROM %i WHERE booking_id = %d AND expires_at > %s', $this->table, $booking_id, $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')));
        if ('' !== (string) $wpdb->last_error) {
            throw new RuntimeException(\esc_html(\sprintf('Failed to read the payment hold expiry: %s', (string) $wpdb->last_error)));
        }
        return null === $expiry ? null : new DateTimeImmutable($expiry, new DateTimeZone('UTC'));
    }
    /**
     * Delete the session hold of a token. A payment hold opened from the token stays.
     *
     * A tab that shares the token (a duplicated tab) must not release the unit of a booking
     * another tab is paying for (V-01).
     *
     * @param string $token Session token.
     *
     * @throws RuntimeException On database failure, so a hold that was not released never passes as released.
     */
    public function delete_by_session_token(string $token): void
    {
        $wpdb = $this->wpdb;
        $this->delete_rows($wpdb->get_col($wpdb->prepare('SELECT id FROM %i WHERE session_token = %s AND booking_id IS NULL', $this->table, $token)));
    }
    /**
     * Delete the payment hold of a booking that was opened from a token.
     *
     * @param string $token      Session token the payment hold carries.
     * @param int    $booking_id Pending booking the payment hold belongs to.
     *
     * @throws RuntimeException On database failure, so a hold that was not released never passes as released.
     */
    public function delete_payment_hold(string $token, int $booking_id): void
    {
        $wpdb = $this->wpdb;
        $this->delete_rows($wpdb->get_col($wpdb->prepare('SELECT id FROM %i WHERE session_token = %s AND booking_id = %d', $this->table, $token, $booking_id)));
    }
    /**
     * Delete rows found by a plain read, one primary key at a time.
     *
     * A delete through the token index would lock the gaps around the token and make the insert
     * of another session's hold wait for this transaction.
     *
     * @param array<int,mixed> $ids Row ids from the read that just ran.
     *
     * @throws RuntimeException When that read or a delete failed.
     */
    private function delete_rows(array $ids): void
    {
        $wpdb = $this->wpdb;
        if ('' !== (string) $wpdb->last_error) {
            throw new RuntimeException(\esc_html(\sprintf('Failed to delete booking lock: %s', (string) $wpdb->last_error)));
        }
        foreach ($ids as $id) {
            if (\false === $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE id = %d', $this->table, (int) $id))) {
                throw new RuntimeException(\esc_html(\sprintf('Failed to delete booking lock: %s', (string) $wpdb->last_error)));
            }
        }
    }
    /**
     * Delete all expired locks.
     *
     * @return int Number of rows deleted.
     */
    public function delete_expired(): int
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE expires_at < %s', $this->table, \gmdate('Y-m-d H:i:s')));
        return \is_int($result) ? $result : 0;
    }
}
