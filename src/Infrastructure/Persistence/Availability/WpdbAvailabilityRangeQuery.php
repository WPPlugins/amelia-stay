<?php

/**
 * Range availability SQL: JSON_TABLE on MySQL 8.0.4+ / MariaDB 10.6+, else per-day counts.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\DatabaseEngine;
/**
 * Booked, lock and date block counts across a date window.
 */
final class WpdbAvailabilityRangeQuery
{
    /**
     * WordPress database abstraction.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb wpdb or test double.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Booked-night counts per calendar date (same shape as JSON_TABLE path).
     *
     * @param array<int, string> $dates        Y-m-d list.
     * @param string             $table        Bookings table identifier.
     * @param int                $property_id  Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param int                $before              Nights blocked before arrival of existing bookings.
     * @param int                $after               Nights blocked after departure of existing bookings.
     * @param int|null           $exclude_booking_id  Omit this booking from counts (modify).
     * @param int|null           $accommodation_id Optional physical room scope.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws \RuntimeException When the read fails: a failed read must never pass as "nothing booked".
     */
    public function query_booked_range_rows(array $dates, string $table, int $property_id, int $accommodation_type_id, int $before, int $after, ?int $exclude_booking_id = null, ?int $accommodation_id = null): array
    {
        $exclude = null !== $exclude_booking_id && $exclude_booking_id > 0 ? $exclude_booking_id : null;
        if ($this->db_supports_json_table_calendar()) {
            return $this->query_booked_range_rows_json_table($dates, $table, $property_id, $accommodation_type_id, $before, $after, $exclude, $accommodation_id);
        }
        return $this->query_booked_range_rows_per_date_fallback($dates, $table, $property_id, $accommodation_type_id, $before, $after, $exclude, $accommodation_id);
    }
    /**
     * Query booked counts using JSON_TABLE.
     *
     * @param array<int, string> $dates        Y-m-d list.
     * @param string             $table        Bookings table identifier.
     * @param int                $property_id  Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param int                $before       Nights blocked before arrival of existing bookings.
     * @param int                $after        Nights blocked after departure of existing bookings.
     * @param int|null           $exclude      Excluded booking id.
     * @param int|null           $accommodation_id Optional physical room scope.
     *
     * @return array<int, array<string, mixed>>
     */
    private function query_booked_range_rows_json_table(array $dates, string $table, int $property_id, int $accommodation_type_id, int $before, int $after, ?int $exclude, ?int $accommodation_id = null): array
    {
        $wpdb = $this->wpdb;
        $dates_json = \wp_json_encode($dates);
        if (!\is_string($dates_json)) {
            if (\function_exists('do_action')) {
                \do_action('ameliastay_availability_dates_json_encode_failed', $dates, \json_last_error_msg());
            }
            return array();
        }
        if (null !== $exclude) {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT j.d AS night_date, COUNT(b.id) AS cnt\n\t\t\t\t\tFROM JSON_TABLE( %s, '\$[*]' COLUMNS (d DATE PATH '\$') ) AS j\n\t\t\t\t\tLEFT JOIN %i b ON (\n\t\t\t\t\t\tb.property_id = %d\n\t\t\t\t\t\tAND b.accommodation_type_id = %d AND (%d = 0 OR b.accommodation_id = %d)\n\t\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\t\tAND b.deleted_at IS NULL\n\t\t\t\t\t\tAND b.check_out IS NOT NULL\n\t\t\t\t\t\tAND b.id <> %d\n\t\t\t\t\t\tAND b.check_in <= DATE_ADD(j.d, INTERVAL %d DAY)\n\t\t\t\t\t\tAND b.check_out > DATE_SUB(j.d, INTERVAL %d DAY)\n\t\t\t\t\t)\n\t\t\t\t\tGROUP BY j.d", $dates_json, $table, $property_id, $accommodation_type_id, $accommodation_id ?? 0, $accommodation_id ?? 0, $exclude, $before, $after), \ARRAY_A);
            return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::BOOKED_COUNTS);
        }
        $rows = $wpdb->get_results($wpdb->prepare("SELECT j.d AS night_date, COUNT(b.id) AS cnt\n\t\t\t\tFROM JSON_TABLE( %s, '\$[*]' COLUMNS (d DATE PATH '\$') ) AS j\n\t\t\t\tLEFT JOIN %i b ON (\n\t\t\t\t\tb.property_id = %d\n\t\t\t\t\tAND b.accommodation_type_id = %d AND (%d = 0 OR b.accommodation_id = %d)\n\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND b.deleted_at IS NULL\n\t\t\t\t\tAND b.check_out IS NOT NULL\n\t\t\t\t\tAND b.check_in <= DATE_ADD(j.d, INTERVAL %d DAY)\n\t\t\t\t\tAND b.check_out > DATE_SUB(j.d, INTERVAL %d DAY)\n\t\t\t\t)\n\t\t\t\tGROUP BY j.d", $dates_json, $table, $property_id, $accommodation_type_id, $accommodation_id ?? 0, $accommodation_id ?? 0, $before, $after), \ARRAY_A);
        return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::BOOKED_COUNTS);
    }
    /**
     * Query booked counts with one query per date when JSON_TABLE is unavailable.
     *
     * @param array<int, string> $dates        Y-m-d list.
     * @param string             $table        Bookings table identifier.
     * @param int                $property_id  Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param int                $before       Nights blocked before arrival of existing bookings.
     * @param int                $after        Nights blocked after departure of existing bookings.
     * @param int|null           $exclude      Excluded booking id.
     * @param int|null           $accommodation_id Optional physical room scope.
     *
     * @return array<int, array<string, mixed>>
     */
    private function query_booked_range_rows_per_date_fallback(array $dates, string $table, int $property_id, int $accommodation_type_id, int $before, int $after, ?int $exclude, ?int $accommodation_id = null): array
    {
        $out = array();
        foreach ($dates as $d) {
            $cnt = $this->query_booked_count_for_date_fallback($table, $property_id, $accommodation_type_id, $d, $before, $after, $exclude, $accommodation_id);
            $out[] = array('night_date' => $d, 'cnt' => $cnt);
        }
        return $out;
    }
    /**
     * Query booked count for one date in the per-date fallback path.
     *
     * @param string   $table        Bookings table identifier.
     * @param int      $property_id  Property id.
     * @param int      $accommodation_type_id Accommodation type id.
     * @param string   $date_ymd     Date Y-m-d.
     * @param int      $before       Nights blocked before arrival of existing bookings.
     * @param int      $after        Nights blocked after departure of existing bookings.
     * @param int|null $exclude      Excluded booking id.
     * @param int|null $accommodation_id Optional physical room scope.
     */
    private function query_booked_count_for_date_fallback(string $table, int $property_id, int $accommodation_type_id, string $date_ymd, int $before, int $after, ?int $exclude, ?int $accommodation_id = null): int
    {
        $wpdb = $this->wpdb;
        if (null !== $exclude) {
            $cnt = $wpdb->get_var($wpdb->prepare('SELECT COUNT(b.id) FROM %i b WHERE b.property_id = %d AND b.accommodation_type_id = %d AND (%d = 0 OR b.accommodation_id = %d)
					AND b.status IN (\'tentative\',\'confirmed\',\'checked_in\')
					AND (b.status != \'tentative\' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())
					AND b.deleted_at IS NULL
					AND b.check_out IS NOT NULL
					AND b.check_in <= DATE_ADD(%s, INTERVAL %d DAY)
					AND b.check_out > DATE_SUB(%s, INTERVAL %d DAY)
					AND b.id <> %d', $table, $property_id, $accommodation_type_id, $accommodation_id ?? 0, $accommodation_id ?? 0, $date_ymd, $before, $date_ymd, $after, $exclude));
            return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::count_or_fail($wpdb, $cnt, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::BOOKED_COUNTS);
        }
        $cnt = $wpdb->get_var($wpdb->prepare('SELECT COUNT(b.id) FROM %i b WHERE b.property_id = %d AND b.accommodation_type_id = %d AND (%d = 0 OR b.accommodation_id = %d)
				AND b.status IN (\'tentative\',\'confirmed\',\'checked_in\')
				AND (b.status != \'tentative\' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())
				AND b.deleted_at IS NULL
				AND b.check_out IS NOT NULL
				AND b.check_in <= DATE_ADD(%s, INTERVAL %d DAY)
				AND b.check_out > DATE_SUB(%s, INTERVAL %d DAY)', $table, $property_id, $accommodation_type_id, $accommodation_id ?? 0, $accommodation_id ?? 0, $date_ymd, $before, $date_ymd, $after));
        return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::count_or_fail($wpdb, $cnt, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::BOOKED_COUNTS);
    }
    /**
     * Lock counts per calendar date (same shape as JSON_TABLE path).
     *
     * @param array<int, string> $dates        Y-m-d list.
     * @param string             $table        Locks table identifier.
     * @param int                $property_id  Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param string             $now_s        UTC expiry threshold.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws \RuntimeException When the read fails: a failed read must never pass as "no holds".
     */
    public function query_locked_range_rows(array $dates, string $table, int $property_id, int $accommodation_type_id, string $now_s): array
    {
        $wpdb = $this->wpdb;
        $bookings = $wpdb->prefix . 'amst_bookings';
        if ($this->db_supports_json_table_calendar()) {
            $dates_json = \wp_json_encode($dates);
            if (!\is_string($dates_json)) {
                if (\function_exists('do_action')) {
                    \do_action('ameliastay_availability_dates_json_encode_failed', $dates, \json_last_error_msg());
                }
                return array();
            }
            $rows = $wpdb->get_results($wpdb->prepare("SELECT j.d AS night_date, COUNT(l.id) AS cnt\n\t\t\t\t\tFROM JSON_TABLE( %s, '\$[*]' COLUMNS (d DATE PATH '\$') ) AS j\n\t\t\t\t\tLEFT JOIN %i l ON (\n\t\t\t\t\t\tl.property_id = %d\n\t\t\t\t\t\tAND l.accommodation_type_id = %d\n\t\t\t\t\t\tAND l.check_in <= j.d\n\t\t\t\t\t\tAND l.check_out > j.d\n\t\t\t\t\t\tAND l.expires_at > %s\n\t\t\t\t\t\tAND (l.booking_id IS NULL OR EXISTS (SELECT 1 FROM %i b WHERE b.id = l.booking_id AND b.property_id = l.property_id AND b.status = 'pending' AND b.deleted_at IS NULL))\n\t\t\t\t\t)\n\t\t\t\t\tGROUP BY j.d", $dates_json, $table, $property_id, $accommodation_type_id, $now_s, $bookings), \ARRAY_A);
            return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::HOLD_COUNTS);
        }
        $out = array();
        foreach ($dates as $d) {
            $cnt = $wpdb->get_var($wpdb->prepare("SELECT COUNT(l.id) FROM %i l WHERE l.property_id = %d AND l.accommodation_type_id = %d\n\t\t\t\t\tAND l.check_in <= %s\n\t\t\t\t\tAND l.check_out > %s\n\t\t\t\t\tAND l.expires_at > %s\n\t\t\t\t\tAND (l.booking_id IS NULL OR EXISTS (SELECT 1 FROM %i b WHERE b.id = l.booking_id AND b.property_id = l.property_id AND b.status = 'pending' AND b.deleted_at IS NULL))", $table, $property_id, $accommodation_type_id, $d, $d, $now_s, $bookings));
            $out[] = array('night_date' => $d, 'cnt' => \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::count_or_fail($wpdb, $cnt, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::HOLD_COUNTS));
        }
        return $out;
    }
    /**
     * Block counts per calendar date (same shape as the booked/lock paths). Blocks of an inactive
     * room are left out: the room is not counted as capacity either.
     *
     * @param array<int, string> $dates                 Y-m-d list.
     * @param string             $table                 Blocks table identifier.
     * @param int                $property_id           Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param int|null           $accommodation_id Optional physical room scope.
     *
     * @return array<int, array<string, mixed>>
     */
    public function query_external_block_range_rows(array $dates, string $table, int $property_id, int $accommodation_type_id, ?int $accommodation_id = null): array
    {
        if ($this->db_supports_json_table_calendar()) {
            return $this->query_external_block_rows_json_table($dates, $table, $property_id, $accommodation_type_id, $accommodation_id);
        }
        $out = array();
        foreach ($dates as $d) {
            $out[] = array('night_date' => $d, 'cnt' => $this->query_external_block_count_for_date_fallback($table, $property_id, $accommodation_type_id, $d, $accommodation_id));
        }
        return $out;
    }
    /**
     * Query block counts using JSON_TABLE.
     *
     * @param array<int, string> $dates                 Y-m-d list.
     * @param string             $table                 Blocks table identifier.
     * @param int                $property_id           Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param int|null           $accommodation_id Optional physical room scope.
     *
     * @return array<int, array<string, mixed>>
     */
    private function query_external_block_rows_json_table(array $dates, string $table, int $property_id, int $accommodation_type_id, ?int $accommodation_id = null): array
    {
        $wpdb = $this->wpdb;
        $rooms = $wpdb->prefix . 'amst_accommodations';
        $dates_json = \wp_json_encode($dates);
        if (!\is_string($dates_json)) {
            if (\function_exists('do_action')) {
                \do_action('ameliastay_availability_dates_json_encode_failed', $dates, \json_last_error_msg());
            }
            return array();
        }
        $rows = $wpdb->get_results($wpdb->prepare("SELECT j.d AS night_date, COUNT(k.id) AS cnt\n\t\t\t\tFROM JSON_TABLE( %s, '\$[*]' COLUMNS (d DATE PATH '\$') ) AS j\n\t\t\t\tLEFT JOIN %i k ON (\n\t\t\t\t\tk.property_id = %d\n\t\t\t\t\tAND k.accommodation_type_id = %d AND (%d = 0 OR k.accommodation_id = %d)\n\t\t\t\t\tAND k.external_check_in <= j.d\n\t\t\t\t\tAND k.external_check_out > j.d\n\t\t\t\t\tAND (k.accommodation_id IS NULL OR EXISTS (SELECT 1 FROM %i r WHERE r.id = k.accommodation_id AND r.property_id = k.property_id AND r.status = 'active'))\n\t\t\t\t)\n\t\t\t\tGROUP BY j.d", $dates_json, $table, $property_id, $accommodation_type_id, $accommodation_id ?? 0, $accommodation_id ?? 0, $rooms), \ARRAY_A);
        return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows);
    }
    /**
     * Query the block count for one date when JSON_TABLE is unavailable.
     *
     * @param string   $table                 Blocks table identifier.
     * @param int      $property_id           Property id.
     * @param int      $accommodation_type_id Accommodation type id.
     * @param string   $date_ymd              Date Y-m-d.
     * @param int|null $accommodation_id Optional physical room scope.
     */
    private function query_external_block_count_for_date_fallback(string $table, int $property_id, int $accommodation_type_id, string $date_ymd, ?int $accommodation_id = null): int
    {
        $wpdb = $this->wpdb;
        $rooms = $wpdb->prefix . 'amst_accommodations';
        $cnt = $wpdb->get_var($wpdb->prepare('SELECT COUNT(k.id) FROM %i k WHERE k.property_id = %d AND k.accommodation_type_id = %d AND (%d = 0 OR k.accommodation_id = %d)
				AND k.external_check_in <= %s
				AND k.external_check_out > %s
				AND (k.accommodation_id IS NULL OR EXISTS (SELECT 1 FROM %i r WHERE r.id = k.accommodation_id AND r.property_id = k.property_id AND r.status = \'active\'))', $table, $property_id, $accommodation_type_id, $accommodation_id ?? 0, $accommodation_id ?? 0, $date_ymd, $date_ymd, $rooms));
        return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::count_or_fail($wpdb, $cnt);
    }
    /**
     * Whether the server supports JSON_TABLE for a JSON array of Y-m-d dates.
     */
    private function db_supports_json_table_calendar(): bool
    {
        $wpdb = $this->wpdb;
        if (!\method_exists($wpdb, 'db_server_info') || DatabaseEngine::is_sqlite($wpdb)) {
            return \false;
        }
        // Not db_version(): it cuts everything after the number, so MariaDB would pass for MySQL.
        $raw = \trim((string) $wpdb->db_server_info());
        if ('' === $raw) {
            return \false;
        }
        $is_maria = \false !== \stripos($raw, 'maria');
        $for_parse = $raw;
        if ($is_maria && 1 === \preg_match('/^5\.5\.5-(\d.+)$/', $raw, $compat)) {
            $for_parse = $compat[1];
        }
        $base = $for_parse;
        if (1 === \preg_match('/^([\d.]+)/', $for_parse, $matches)) {
            $base = $matches[1];
        }
        if ($is_maria) {
            return \version_compare($base, '10.6.0', '>=');
        }
        return \version_compare($base, '8.0.4', '>=');
    }
}
