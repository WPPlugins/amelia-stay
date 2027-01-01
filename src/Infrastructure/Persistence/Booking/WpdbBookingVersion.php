<?php

/**
 * Booking version (`updated_at`) written by the plugin instead of the database clock.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Moves `updated_at` in UTC exactly when a saved booking row changed.
 */
final class WpdbBookingVersion
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var string
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object $wpdb  WordPress database handle.
     * @param string $table Bookings table name.
     */
    public function __construct(object $wpdb, string $table)
    {
        $this->wpdb = $wpdb;
        $this->table = $table;
    }
    /**
     * Move the booking version only when the row really changed, as the database clock used to.
     *
     * A save that changes nothing keeps `updated_at`, so it cannot invalidate a preview that
     * another administrator is about to commit.
     *
     * @param Booking $booking Saved booking.
     * @param int     $changed Rows the update changed.
     *
     * @throws \RuntimeException On database failure.
     */
    public function touch_when_changed(Booking $booking, int $changed): void
    {
        if ($changed < 1) {
            return;
        }
        // Some callers have already reset the entity timestamp. Advance the locked row itself.
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('UPDATE %i SET updated_at = GREATEST(%s, DATE_ADD(updated_at, INTERVAL 1 SECOND)) WHERE id = %d AND property_id = %d', $this->table, gmdate('Y-m-d H:i:s'), $booking->id, $booking->property_id));
        if (1 !== $result) {
            throw new \RuntimeException(\esc_html(\sprintf('Failed to update booking %d: %s', $booking->id, (string) $wpdb->last_error)));
        }
        $stored = $wpdb->get_var($wpdb->prepare('SELECT updated_at FROM %i WHERE id = %d AND property_id = %d', $this->table, $booking->id, $booking->property_id));
        if (null === $stored) {
            throw new \RuntimeException(\esc_html(\sprintf('Failed to read booking version %d: %s', $booking->id, (string) $wpdb->last_error)));
        }
        $booking->timestamps->updated_at = new DateTimeImmutable($stored, new DateTimeZone('UTC'));
    }
}
