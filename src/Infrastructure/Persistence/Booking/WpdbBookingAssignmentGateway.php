<?php

/**
 * Physical-room booking assignment collision query.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard;
use DateTimeImmutable;
/**
 * Keeps assignment-specific SQL outside the core booking repository.
 */
final class WpdbBookingAssignmentGateway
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
     * @param object $wpdb  WordPress database connection.
     * @param string $table Booking table.
     */
    public function __construct(object $wpdb, string $table)
    {
        $this->wpdb = $wpdb;
        $this->table = $table;
    }
    /**
     * Check for another inventory-holding booking assigned over the range.
     *
     * @param int               $property_id       Property scope.
     * @param int               $accommodation_id  Physical room id.
     * @param DateTimeImmutable $check_in          Inclusive arrival.
     * @param DateTimeImmutable $check_out         Exclusive departure.
     * @param int|null          $exclude_booking_id Booking id excluded from the check.
     *
     * @throws \RuntimeException When the read fails: a failed read must never pass as "room free".
     */
    public function has_overlap(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id): bool
    {
        $wpdb = $this->wpdb;
        $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i\n\t\t\t\tWHERE property_id = %d AND accommodation_id = %d AND deleted_at IS NULL\n\t\t\t\t\tAND id != %d\n\t\t\t\t\tAND status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (status != 'tentative' OR hold_expires_at IS NULL OR hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND check_in < %s AND check_out > %s", $this->table, $property_id, $accommodation_id, $exclude_booking_id ?? 0, $check_out->format('Y-m-d'), $check_in->format('Y-m-d')));
        return WpdbAvailabilityReadGuard::count_or_fail($wpdb, $count, WpdbAvailabilityReadGuard::ASSIGNED_STAYS) > 0;
    }
    /**
     * Find rows for active assigned bookings overlapping the range.
     *
     * @param int               $property_id       Property scope.
     * @param int               $accommodation_id  Physical room id.
     * @param DateTimeImmutable $check_in          Inclusive arrival.
     * @param DateTimeImmutable $check_out         Exclusive departure.
     * @param int|null          $exclude_booking_id Booking id excluded from results.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws \RuntimeException When the read fails: a failed read must never pass as "room free".
     */
    public function find_overlap_rows(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM %i\n\t\t\t\tWHERE property_id = %d AND accommodation_id = %d AND deleted_at IS NULL\n\t\t\t\t\tAND id != %d\n\t\t\t\t\tAND status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (status != 'tentative' OR hold_expires_at IS NULL OR hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND check_in < %s AND check_out > %s\n\t\t\t\tORDER BY check_in ASC, id ASC", $this->table, $property_id, $accommodation_id, $exclude_booking_id ?? 0, $check_out->format('Y-m-d'), $check_in->format('Y-m-d')), \ARRAY_A);
        return WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows, WpdbAvailabilityReadGuard::ASSIGNED_STAYS);
    }
}
