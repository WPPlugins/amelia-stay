<?php

/**
 * Transactional booking confirmation token hashes in WordPress storage.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Repository\BookingConfirmationTokenRepositoryInterface;
use RuntimeException;
/** Assigns exactly once; normal booking updates never overwrite this column. */
final class WpdbBookingConfirmationTokenRepository implements BookingConfirmationTokenRepositoryInterface
{
    /**
     * Database connection.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object|null $database Database connection or test double.
     */
    public function __construct(?object $database = null)
    {
        global $wpdb;
        $this->wpdb = $database ?? $wpdb;
    }
    /**
     * Assign the digest before the creation transaction commits.
     *
     * @param int    $booking_id Booking identity.
     * @param string $token_hash SHA-256 digest.
     * @throws RuntimeException When the booking could not be assigned exactly once.
     */
    public function assign(int $booking_id, string $token_hash): void
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('UPDATE %i SET confirmation_token_hash = %s WHERE id = %d AND confirmation_token_hash IS NULL', $wpdb->prefix . 'amst_bookings', $token_hash, $booking_id));
        if (1 !== $result) {
            throw new RuntimeException('Booking confirmation token could not be assigned.');
        }
    }
    /**
     * Look up only the identity, including removed bookings.
     *
     * @param string $token_hash SHA-256 digest.
     */
    public function find_booking_id(string $token_hash): ?int
    {
        $wpdb = $this->wpdb;
        $value = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE confirmation_token_hash = %s LIMIT 1', $wpdb->prefix . 'amst_bookings', $token_hash));
        return null === $value ? null : (int) $value;
    }
}
