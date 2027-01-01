<?php

/**
 * Property-wide availability projections for calendar statistics and the public availability calendar.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
/**
 * Loads availability maps without issuing one query per accommodation type.
 */
final class WpdbAvailabilityBatchQuery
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
     * Schema probes for optional availability tables and columns.
     *
     * @var WpdbAvailabilitySchemaHelper
     */
    private \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilitySchemaHelper $schema;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->reader = new \AmeliaStay\Infrastructure\Persistence\Availability\StoredBlockReader($wpdb);
        $this->schema = new \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilitySchemaHelper($wpdb);
    }
    /**
     * Active physical accommodation counts by type.
     *
     * @param int $property_id Property scope.
     *
     * @return array<int, int>
     */
    public function count_active_by_type(int $property_id): array
    {
        if ($property_id < 1) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT accommodation_type_id, COUNT(*) AS value FROM %i
				WHERE property_id = %d AND status = %s GROUP BY accommodation_type_id', $wpdb->prefix . 'amst_accommodations', $property_id, 'active'), \ARRAY_A);
        return $this->values_by_type($rows);
    }
    /**
     * Booked counts by accommodation type and date, including type-specific buffers.
     *
     * @param int               $property_id         Property scope.
     * @param DateTimeImmutable $from                First day, inclusive.
     * @param DateTimeImmutable $to                  Last day, inclusive.
     * @param bool              $include_checked_out Whether checked-out bookings consume their nights.
     *
     * @return array<int, array<string, int>>
     *
     * @throws RuntimeException When the database reported an error (never read as "nothing booked").
     */
    public function count_booked_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, bool $include_checked_out = \true): array
    {
        $bookings = $this->wpdb->prefix . 'amst_bookings';
        $dates = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::enumerate_dates_ymd($from, $to);
        if ($property_id < 1 || array() === $dates || !$this->schema->column_exists($bookings, 'accommodation_type_id')) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.accommodation_type_id, b.check_in AS start_date, b.check_out AS end_date,\n\t\t\t\t\tt.buffer_nights_before, t.buffer_nights_after\n\t\t\t\tFROM %i b\n\t\t\t\tINNER JOIN %i t ON t.id = b.accommodation_type_id AND t.property_id = b.property_id\n\t\t\t\tWHERE b.property_id = %d\n\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in','checked_out')\n\t\t\t\t\tAND (%d = 1 OR b.status != 'checked_out')\n\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND b.deleted_at IS NULL AND b.check_out IS NOT NULL\n\t\t\t\t\tAND b.check_in <= DATE_ADD(%s, INTERVAL t.buffer_nights_before DAY)\n\t\t\t\t\tAND b.check_out > DATE_SUB(%s, INTERVAL t.buffer_nights_after DAY)", $bookings, $wpdb->prefix . 'amst_accommodation_types', $property_id, (int) $include_checked_out, $to->format('Y-m-d'), $from->format('Y-m-d')), \ARRAY_A);
        return $this->aggregate_count_ranges(\AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::BOOKED_COUNTS), $dates, \true);
    }
    /**
     * Active booking-lock counts by accommodation type and date.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     * @param DateTimeImmutable $now         Current instant for expiry checks.
     *
     * @return array<int, array<string, int>>
     */
    public function count_locked_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $now): array
    {
        $table = $this->wpdb->prefix . 'amst_booking_locks';
        $dates = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::enumerate_dates_ymd($from, $to);
        if ($property_id < 1 || array() === $dates || !$this->schema->table_exists($table)) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT l.accommodation_type_id, l.check_in AS start_date, l.check_out AS end_date,\n\t\t\t\t\t0 AS buffer_nights_before, 0 AS buffer_nights_after\n\t\t\t\tFROM %i l WHERE l.property_id = %d AND l.check_in <= %s AND l.check_out > %s AND l.expires_at > %s\n\t\t\t\tAND (l.booking_id IS NULL OR EXISTS (SELECT 1 FROM %i b WHERE b.id = l.booking_id AND b.property_id = l.property_id AND b.status = 'pending' AND b.deleted_at IS NULL))", $table, $property_id, $to->format('Y-m-d'), $from->format('Y-m-d'), $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'), $wpdb->prefix . 'amst_bookings'), \ARRAY_A);
        return $this->aggregate_count_ranges(\AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::HOLD_COUNTS), $dates, \false);
    }
    /**
     * Distinct out-of-order accommodations by type and date.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     *
     * @return array<int, array<string, int>>
     */
    public function count_out_of_order_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $table = $this->wpdb->prefix . 'amst_accommodation_service_periods';
        $dates = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::enumerate_dates_ymd($from, $to);
        if ($property_id < 1 || array() === $dates || !$this->schema->table_exists($table)) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT DISTINCT a.accommodation_type_id, p.accommodation_id,
					p.start_date, p.end_date
				FROM %i p
				INNER JOIN %i a ON a.id = p.accommodation_id AND a.property_id = p.property_id
				WHERE p.property_id = %d AND a.status = %s AND p.service_status = %s
					AND p.deleted_at IS NULL AND p.start_date <= %s
					AND (p.end_date IS NULL OR p.end_date > %s)', $table, $wpdb->prefix . 'amst_accommodations', $property_id, 'active', 'out_of_order', $to->format('Y-m-d'), $from->format('Y-m-d')), \ARRAY_A);
        return $this->aggregate_distinct_accommodations($rows, $dates);
    }
    /**
     * Date block counts by accommodation type and date (one unit per block per night).
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     *
     * @return array<int, array<string, int>>
     *
     * @throws RuntimeException When the database reported an error (never read as "no blocks").
     */
    public function count_external_blocks_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $dates = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::enumerate_dates_ymd($from, $to);
        if ($property_id < 1 || array() === $dates) {
            return array();
        }
        $rows = $this->reader->inventory_rows($property_id, $from->format('Y-m-d'), $to->format('Y-m-d'));
        return $this->aggregate_count_ranges($rows, $dates, \false);
    }
    /**
     * Convert grouped scalar rows to an accommodation-type map.
     *
     * @param mixed $rows Database rows.
     *
     * @return array<int, int>
     */
    private function values_by_type($rows): array
    {
        $result = array();
        foreach (\is_array($rows) ? $rows : array() as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $result[(int) $row['accommodation_type_id']] = (int) $row['value'];
        }
        return $result;
    }
    /**
     * Fold booking or lock ranges into type/date counts.
     *
     * @param mixed              $rows     Database rows.
     * @param array<int, string> $dates    Requested dates.
     * @param bool               $buffered Apply per-type booking buffers.
     *
     * @return array<int, array<string, int>>
     */
    private function aggregate_count_ranges($rows, array $dates, bool $buffered): array
    {
        $result = array();
        // SQL buffer widening only selects candidates; these shifted dates decide membership.
        foreach (\is_array($rows) ? $rows : array() as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $type_id = (int) $row['accommodation_type_id'];
            $start = new DateTimeImmutable((string) $row['start_date']);
            $end = new DateTimeImmutable((string) $row['end_date']);
            if ($buffered) {
                $start = $this->shift_date($start, -(int) $row['buffer_nights_before']);
                $end = $this->shift_date($end, (int) $row['buffer_nights_after']);
            }
            foreach ($dates as $date) {
                if ($start->format('Y-m-d') <= $date && $end->format('Y-m-d') > $date) {
                    $result[$type_id][$date] = (int) ($result[$type_id][$date] ?? 0) + 1;
                }
            }
        }
        return $result;
    }
    /**
     * Fold OOO ranges into distinct accommodation counts by type and date.
     *
     * @param mixed              $rows  Database rows.
     * @param array<int, string> $dates Requested dates.
     *
     * @return array<int, array<string, int>>
     */
    private function aggregate_distinct_accommodations($rows, array $dates): array
    {
        $rooms = array();
        foreach (\is_array($rows) ? $rows : array() as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $this->add_distinct_accommodation_dates($rooms, $row, $dates);
        }
        $result = array();
        foreach ($rooms as $type_id => $dates_to_rooms) {
            foreach ($dates_to_rooms as $date => $accommodations) {
                $result[$type_id][$date] = \count($accommodations);
            }
        }
        return $result;
    }
    /**
     * Add one service-period row to its intersecting type/date buckets.
     *
     * @param array<int, array<string, array<int, bool>>> $rooms Distinct room buckets.
     * @param array<string, mixed>                        $row   Service-period row.
     * @param array<int, string>                          $dates Requested dates.
     */
    private function add_distinct_accommodation_dates(array &$rooms, array $row, array $dates): void
    {
        $type_id = (int) $row['accommodation_type_id'];
        $start = (string) $row['start_date'];
        $end = isset($row['end_date']) ? (string) $row['end_date'] : null;
        foreach ($dates as $date) {
            if ($this->service_period_contains_date($start, $end, $date)) {
                $rooms[$type_id][$date][(int) $row['accommodation_id']] = \true;
            }
        }
    }
    /**
     * Whether a half-open service period contains a date.
     *
     * @param string      $start Period start.
     * @param string|null $end   Exclusive period end.
     * @param string      $date  Date under test.
     */
    private function service_period_contains_date(string $start, ?string $end, string $date): bool
    {
        return $start <= $date && (null === $end || $end > $date);
    }
    /**
     * Shift a date by a signed day count.
     *
     * @param DateTimeImmutable $date Date to shift.
     * @param int               $days Signed day count.
     */
    private function shift_date(DateTimeImmutable $date, int $days): DateTimeImmutable
    {
        if (0 === $days) {
            return $date;
        }
        $interval = new DateInterval('P' . \abs($days) . 'D');
        return 0 < $days ? $date->add($interval) : $date->sub($interval);
    }
}
