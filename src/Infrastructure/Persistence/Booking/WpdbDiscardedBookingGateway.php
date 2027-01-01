<?php

/**
 * Writes discarded booking visibility without changing inventory-owning lifecycle states.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use DateTimeImmutable;
use DateTimeZone;
/** Scoped discard and financial-reconciliation restoration writes. */
final class WpdbDiscardedBookingGateway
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
     * @param object $wpdb WordPress database.
     * @param string $table Booking table.
     */
    public function __construct(object $wpdb, string $table)
    {
        $this->wpdb = $wpdb;
        $this->table = $table;
    }
    /**
     * Soft-delete a committed checkout after initiation fails.
     *
     * @param Booking $booking Booking to discard.
     * @throws \RuntimeException When no row was discarded.
     */
    public function discard(Booking $booking): void
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $updated = $this->wpdb->update($this->table, array('deleted_at' => $now, 'updated_at' => $now), array('id' => $booking->id, 'property_id' => $booking->property_id), array('%s', '%s'), array('%d', '%d'));
        if (\false === $updated || 0 === $updated) {
            throw new \RuntimeException('Failed to discard the booking after payment initiation failed.');
        }
    }
    /**
     * Restore only deleted rows, converting pending bookings to cancelled.
     *
     * @param int $property_id Owning property.
     * @param int $booking_id Discarded booking ID.
     * @return array<string,mixed>|null The restored row, or no deleted match.
     * @throws \RuntimeException When the write fails.
     */
    public function restore(int $property_id, int $booking_id): ?array
    {
        $wpdb = $this->wpdb;
        $restored = $wpdb->query($wpdb->prepare('UPDATE %i SET cancelled_at = CASE WHEN status = %s THEN COALESCE(cancelled_at, UTC_TIMESTAMP()) ELSE cancelled_at END,
			status = CASE WHEN status = %s THEN %s ELSE status END, deleted_at = NULL, updated_at = UTC_TIMESTAMP()
			WHERE property_id = %d AND id = %d AND deleted_at IS NOT NULL', $this->table, 'pending', 'pending', 'cancelled', $property_id, $booking_id));
        if (\false === $restored) {
            throw new \RuntimeException('Failed to restore a discarded booking for payment reconciliation.');
        }
        if (0 === $restored) {
            return null;
        }
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND id = %d AND deleted_at IS NULL LIMIT 1 FOR UPDATE', $this->table, $property_id, $booking_id), \ARRAY_A);
        return \is_array($row) ? $row : null;
    }
}
