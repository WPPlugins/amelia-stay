<?php

/**
 * Property-wide attention projection shared by Dashboard and Bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Service\BookingAttentionRules;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
/** Reuses calendar conflict inputs, including nights above capacity and service periods. */
final class BookingAttentionQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Read attention membership once for all tabs and Dashboard.
     *
     * @param int                 $property_id Property scope.
     * @param array<string,mixed> $conflicts Calendar conflicts.
     * @return array<int,array<string,mixed>>
     * @throws RuntimeException On database failure.
     */
    public function run(int $property_id, array $conflicts): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id, b.status, b.check_in, b.check_out, b.hold_expires_at, b.accommodation_id,\n\t\t\tb.accommodation_type_id, p.timezone, p.check_in_time,\n\t\t\tDATE_SUB(b.check_in, INTERVAL t.buffer_nights_before DAY) AS demand_from,\n\t\t\tDATE_ADD(b.check_out, INTERVAL t.buffer_nights_after DAY) AS demand_to,\n\t\t\t(SELECT MIN(pt.due_date) FROM %i pt WHERE pt.property_id = b.property_id AND pt.booking_id = b.id\n\t\t\t\tAND pt.kind = 'payment' AND pt.method = 'bank_transfer' AND pt.status = 'pending' AND pt.deleted_at IS NULL) AS transfer_due_date\n\t\t\tFROM %i b INNER JOIN %i t ON t.id = b.accommodation_type_id AND t.property_id = b.property_id\n\t\t\tINNER JOIN %i p ON p.id = b.property_id\n\t\t\tWHERE b.property_id = %d AND b.deleted_at IS NULL AND t.deleted_at IS NULL AND t.status = 'active'\n\t\t\tAND b.status IN ('tentative','confirmed','checked_in','checked_out')", $wpdb->prefix . 'amst_payments', $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_accommodation_types', $wpdb->prefix . 'amst_properties', $property_id), \ARRAY_A);
        if ('' !== (string) $wpdb->last_error) {
            throw new RuntimeException('Booking attention read failed.');
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $conflict_ids = BookingAttentionRules::conflict_ids($conflicts['events'] ?? array());
        $result = array();
        foreach ($rows ?? array() as $row) {
            $today = $now->setTimezone(new DateTimeZone($row['timezone']))->format('Y-m-d');
            $conflict = in_array((int) $row['id'], $conflict_ids, \true) || $this->overbooked($row, $conflicts['overbooking_conflicts'] ?? array());
            $issues = BookingAttentionRules::issues($row, $today, $now->format('Y-m-d H:i:s'), $conflict);
            if (array() !== $issues) {
                $result[] = array('id' => (int) $row['id'], 'issues' => $issues, 'urgency' => self::urgency($row, $issues, $today), 'check_in' => $row['check_in']);
            }
        }
        usort($result, static fn(array $left, array $right): int => array($left['urgency'], $left['check_in'], $left['id']) <=> array($right['urgency'], $right['check_in'], $right['id']));
        return $result;
    }
    /**
     * Earliest moment an issue of the booking needs staff, as a UTC SQL timestamp.
     *
     * Unassigned arrivals are due at check-in time, holds when they expire, and a late
     * bank transfer since the start of the day after its due date. Conflicts alone have no deadline.
     *
     * @param array<string,mixed> $row    Booking projection.
     * @param string[]            $issues Issues of the booking.
     * @param string              $today  Property-local date.
     */
    private static function urgency(array $row, array $issues, string $today): string
    {
        $timezone = new DateTimeZone($row['timezone']);
        $utc = new DateTimeZone('UTC');
        $deadlines = array('9999-12-31');
        if (in_array('unassigned', $issues, \true)) {
            $deadlines[] = (new DateTimeImmutable($today . ' ' . $row['check_in_time'], $timezone))->setTimezone($utc)->format('Y-m-d H:i:s');
        }
        if (in_array('on_hold', $issues, \true) && !empty($row['hold_expires_at'])) {
            $deadlines[] = (string) $row['hold_expires_at'];
        }
        if (in_array('transfer_overdue', $issues, \true)) {
            $deadlines[] = (new DateTimeImmutable($row['transfer_due_date'] . ' 00:00:00', $timezone))->add(new DateInterval('P1D'))->setTimezone($utc)->format('Y-m-d H:i:s');
        }
        return min($deadlines);
    }
    /**
     * Include demand buffers in the nights above capacity.
     *
     * @param array<string,mixed>            $booking Booking demand.
     * @param array<int,array<string,mixed>> $nights Calendar nights above capacity.
     */
    private function overbooked(array $booking, array $nights): bool
    {
        foreach ($nights as $night) {
            if ((int) $booking['accommodation_type_id'] === (int) $night['accommodation_type_id'] && $booking['demand_from'] <= $night['date'] && $booking['demand_to'] > $night['date']) {
                return \true;
            }
        }
        return \false;
    }
}
