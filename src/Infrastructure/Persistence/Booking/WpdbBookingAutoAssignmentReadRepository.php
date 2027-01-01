<?php

/**
 * Bulk read models for booking auto-assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Infrastructure\Persistence\Availability\StoredBlockReader;
use AmeliaStay\Domain\Booking\Repository\BookingAutoAssignmentReadRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard;
/**
 * Loads a property-scoped auto-assignment snapshot without per-booking queries.
 */
final class WpdbBookingAutoAssignmentReadRepository implements BookingAutoAssignmentReadRepositoryInterface
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Reads the stored blocks.
     *
     * @var ExternalBlockReaderInterface
     */
    private ExternalBlockReaderInterface $reader;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->reader = new StoredBlockReader($wpdb);
    }
    /**
     * Eligible unassigned bookings in deterministic planning order.
     *
     * @param int        $property_id Property scope.
     * @param int[]|null $booking_ids Selected booking ids, or null for all.
     * @param int        $limit       Maximum rows.
     *
     * @return array<int,array<string,mixed>>
     */
    public function find_candidate_bookings(int $property_id, ?array $booking_ids, int $limit): array
    {
        if (array() === $booking_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        if (null === $booking_ids) {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id, b.booking_number, b.accommodation_type_id, b.check_in, b.check_out,\n\t\t\t\tb.status, b.created_at, b.updated_at\n\t\t\tFROM %i b\n\t\t\tWHERE b.property_id = %d AND b.accommodation_id IS NULL AND b.deleted_at IS NULL\n\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\tORDER BY b.check_in ASC,\n\t\t\t\tCASE b.status WHEN 'checked_in' THEN 0 WHEN 'confirmed' THEN 1 ELSE 2 END ASC,\n\t\t\t\tb.created_at ASC, b.id ASC\n\t\t\tLIMIT %d", $wpdb->prefix . 'amst_bookings', $property_id, $limit), \ARRAY_A);
        } else {
            $prepare_args = array_merge(array($wpdb->prefix . 'amst_bookings', $property_id), $booking_ids, array($limit));
            $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id, b.booking_number, b.accommodation_type_id, b.check_in, b.check_out,\n\t\t\t\tb.status, b.created_at, b.updated_at\n\t\t\tFROM %i b\n\t\t\tWHERE b.property_id = %d AND b.accommodation_id IS NULL AND b.deleted_at IS NULL\n\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\tAND b.id IN (" . \implode(', ', \array_fill(0, \count($booking_ids), '%d')) . ')
			ORDER BY b.check_in ASC,
				CASE b.status WHEN \'checked_in\' THEN 0 WHEN \'confirmed\' THEN 1 ELSE 2 END ASC,
				b.created_at ASC, b.id ASC
			LIMIT %d', $prepare_args), \ARRAY_A);
        }
        return \array_map(fn(array $row): array => $this->map_booking($row), \is_array($rows) ? $rows : array());
    }
    /**
     * Active rooms for required accommodation types.
     *
     * @param int   $property_id Property scope.
     * @param int[] $accommodation_type_ids Accommodation type ids.
     *
     * @return array<int,array<string,mixed>>
     */
    public function find_rooms(int $property_id, array $accommodation_type_ids): array
    {
        if (array() === $accommodation_type_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $prepare_args = array_merge(array($wpdb->prefix . 'amst_accommodations', $property_id), $accommodation_type_ids);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT a.id, a.accommodation_type_id, a.accommodation_number,\n\t\t\t\ta.housekeeping_status, a.sort_order\n\t\t\tFROM %i a\n\t\t\tWHERE a.property_id = %d AND a.status = 'active' AND a.accommodation_type_id IN (" . \implode(', ', \array_fill(0, \count($accommodation_type_ids), '%d')) . ')
			ORDER BY a.accommodation_type_id ASC, a.sort_order ASC, a.id ASC', $prepare_args), \ARRAY_A);
        return \array_map(fn(array $row): array => $this->map_room($row), \is_array($rows) ? $rows : array());
    }
    /**
     * Existing assigned stays overlapping the preview horizon.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Room ids.
     * @param string $from Inclusive range start.
     * @param string $to   Exclusive range end.
     *
     * @return array<int,array<string,mixed>>
     *
     * @throws \RuntimeException When the read fails: a failed read must never pass as "room free".
     */
    public function find_assigned_stays(int $property_id, array $accommodation_ids, string $from, string $to): array
    {
        if (array() === $accommodation_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $prepare_args = array_merge(array($wpdb->prefix . 'amst_bookings', $property_id, $to, $from), $accommodation_ids);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id AS booking_id, b.accommodation_id, b.check_in, b.check_out\n\t\t\tFROM %i b\n\t\t\tWHERE b.property_id = %d AND b.deleted_at IS NULL\n\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\tAND b.check_in < %s AND b.check_out > %s AND b.accommodation_id IN (" . \implode(', ', \array_fill(0, \count($accommodation_ids), '%d')) . ')
			ORDER BY b.accommodation_id ASC, b.check_in ASC, b.id ASC', $prepare_args), \ARRAY_A);
        return \array_map(fn(array $row): array => $this->map_stay($row), WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows, WpdbAvailabilityReadGuard::ASSIGNED_STAYS));
    }
    /**
     * Count live assigned stays ending after property-local today using a plain read.
     *
     * The caller holds the type lock before its first consistent read. Locking booking
     * rows here would invert manual assignment's booking-then-room lock order.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Room identifiers.
     * @param string $today Property-local date.
     * @return array<int,int>
     * @throws \RuntimeException When the count cannot be read.
     */
    public function count_upcoming_stays(int $property_id, array $accommodation_ids, string $today): array
    {
        if (array() === $accommodation_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $counts = \array_fill_keys($accommodation_ids, 0);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.accommodation_id, COUNT(*) AS upcoming_bookings\n\t\t\tFROM %i b\n\t\t\tWHERE b.property_id = %d AND b.deleted_at IS NULL\n\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\tAND b.check_out > %s AND b.accommodation_id IN (" . \implode(', ', \array_fill(0, \count($accommodation_ids), '%d')) . ')
			GROUP BY b.accommodation_id', \array_merge(array($wpdb->prefix . 'amst_bookings', $property_id, $today), $accommodation_ids)), \ARRAY_A);
        if (!\is_array($rows) || '' !== (string) ($wpdb->last_error ?? '')) {
            throw new \RuntimeException('Upcoming assigned stay lookup failed.');
        }
        foreach ($rows as $row) {
            $counts[(int) $row['accommodation_id']] = (int) $row['upcoming_bookings'];
        }
        return $counts;
    }
    /**
     * OOO and OOS periods overlapping the preview horizon.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Room ids.
     * @param string $from Inclusive range start.
     * @param string $to   Exclusive range end.
     *
     * @return array<int,array<string,mixed>>
     */
    public function find_service_periods(int $property_id, array $accommodation_ids, string $from, string $to): array
    {
        if (array() === $accommodation_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $prepare_args = array_merge(array($wpdb->prefix . 'amst_accommodation_service_periods', $property_id, $to, $from), $accommodation_ids);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT p.accommodation_id, p.service_status, p.start_date, p.end_date\n\t\t\tFROM %i p\n\t\t\tWHERE p.property_id = %d AND p.deleted_at IS NULL\n\t\t\t\tAND p.service_status IN ('out_of_order','out_of_service')\n\t\t\t\tAND p.start_date < %s AND (p.end_date IS NULL OR p.end_date > %s)\n\t\t\t\tAND p.accommodation_id IN (" . \implode(', ', \array_fill(0, \count($accommodation_ids), '%d')) . ')
			ORDER BY p.accommodation_id ASC, p.start_date ASC, p.id ASC', $prepare_args), \ARRAY_A);
        return \array_map(fn(array $row): array => $this->map_period($row), \is_array($rows) ? $rows : array());
    }
    /**
     * Fixed blocks overlapping the preview range, including pending removal.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Physical rooms.
     * @param string $from Inclusive first date.
     * @param string $to Exclusive last date.
     * @return array<int,array<string,mixed>>
     * @throws \RuntimeException When validation or persistence fails.
     */
    public function find_external_blocks(int $property_id, array $accommodation_ids, string $from, string $to): array
    {
        return $this->reader->assignment_rows($property_id, $accommodation_ids, $from, $to);
    }
    /**
     * Normalize one booking row.
     *
     * @param array<string,mixed> $row Database row.
     *
     * @return array<string,mixed>
     */
    private function map_booking(array $row): array
    {
        return array('booking_id' => (int) $row['id'], 'booking_number' => (string) $row['booking_number'], 'accommodation_type_id' => (int) $row['accommodation_type_id'], 'check_in' => (string) $row['check_in'], 'check_out' => (string) $row['check_out'], 'status' => (string) $row['status'], 'created_at' => (string) $row['created_at'], 'expected_version' => $this->utc_version((string) $row['updated_at']));
    }
    /**
     * Normalize one room row.
     *
     * @param array<string,mixed> $row Database row.
     *
     * @return array<string,mixed>
     */
    private function map_room(array $row): array
    {
        return array('accommodation_id' => (int) $row['id'], 'accommodation_type_id' => (int) $row['accommodation_type_id'], 'accommodation_number' => (string) $row['accommodation_number'], 'housekeeping_status' => (string) $row['housekeeping_status'], 'sort_order' => (int) $row['sort_order']);
    }
    /**
     * Normalize one assigned stay row.
     *
     * @param array<string,mixed> $row Database row.
     *
     * @return array<string,mixed>
     */
    private function map_stay(array $row): array
    {
        return array('booking_id' => (int) $row['booking_id'], 'accommodation_id' => (int) $row['accommodation_id'], 'check_in' => (string) $row['check_in'], 'check_out' => (string) $row['check_out']);
    }
    /**
     * Normalize one service period row.
     *
     * @param array<string,mixed> $row Database row.
     *
     * @return array<string,mixed>
     */
    private function map_period(array $row): array
    {
        return array('accommodation_id' => (int) $row['accommodation_id'], 'service_status' => (string) $row['service_status'], 'start_date' => (string) $row['start_date'], 'end_date' => null !== $row['end_date'] ? (string) $row['end_date'] : null);
    }
    /**
     * Normalize a database UTC timestamp for API concurrency checks.
     *
     * @param string $value Database timestamp.
     */
    private function utc_version(string $value): string
    {
        $normalized = \str_replace(' ', 'T', $value);
        return substr_compare($normalized, 'Z', -strlen('Z')) === 0 ? $normalized : $normalized . 'Z';
    }
}
