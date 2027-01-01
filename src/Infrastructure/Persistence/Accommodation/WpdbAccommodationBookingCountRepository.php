<?php

/**
 * WordPress $wpdb accommodation booking count queries.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationBookingCountRepositoryInterface;
use DateTimeImmutable;
/**
 * Counts in-house and upcoming bookings assigned to each room.
 */
final class WpdbAccommodationBookingCountRepository implements AccommodationBookingCountRepositoryInterface
{
    /**
     * WordPress database abstraction (or test double).
     *
     * @var object
     */
    private $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database object.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Count active bookings per assigned room whose stay ends after a date.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $after       Stays ending on or before this date are ignored.
     *
     * @return array<int, int>
     */
    public function count_assigned_after(int $property_id, DateTimeImmutable $after): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT accommodation_id, COUNT(*) AS booking_count FROM %i\n\t\t\t\tWHERE property_id = %d AND accommodation_id IS NOT NULL AND deleted_at IS NULL\n\t\t\t\t\tAND status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (status != 'tentative' OR hold_expires_at IS NULL OR hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND check_out > %s\n\t\t\t\tGROUP BY accommodation_id", $wpdb->prefix . 'amst_bookings', $property_id, $after->format('Y-m-d')), \ARRAY_A);
        $counts = array();
        foreach (\is_array($rows) ? $rows : array() as $row) {
            $counts[(int) $row['accommodation_id']] = (int) $row['booking_count'];
        }
        return $counts;
    }
}
