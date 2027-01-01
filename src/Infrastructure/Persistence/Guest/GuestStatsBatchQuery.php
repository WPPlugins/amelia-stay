<?php

/**
 * Batch guest booking stats query.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ReadModel\GuestStats;
/**
 * Reads aggregate booking stats for guest list rows.
 */
final class GuestStatsBatchQuery
{
    /**
     * Run the batch stats query.
     *
     * @param object          $wpdb           WordPress database object.
     * @param string          $bookings_table Bookings table including prefix.
     * @param array<int, int> $guest_ids      Guest ids.
     * @param int|null        $property_id    Optional property scope.
     *
     * @return array<int, GuestStats>
     */
    public static function run(object $wpdb, string $bookings_table, array $guest_ids, ?int $property_id = null): array
    {
        $ids = self::normalize_guest_ids($guest_ids);
        if (array() === $ids) {
            return array();
        }
        $stats = self::empty_stats_for_guest_ids($ids, $property_id);
        $rows = self::query_rows($wpdb, $bookings_table, $ids, $property_id);
        if (!\is_array($rows)) {
            return $stats;
        }
        foreach ($rows as $row) {
            if (\is_array($row)) {
                self::merge_row($stats, $row, $property_id);
            }
        }
        return $stats;
    }
    /**
     * Query aggregate rows.
     *
     * Stays, nights and first/last stay count booked stays (confirmed, checked-in and
     * checked-out bookings: past, current or upcoming), the same bookings spend is
     * usually paid for (AMST-391). Pending, tentative, cancelled and no-show bookings
     * are not stays.
     *
     * @param object   $wpdb           WordPress database object.
     * @param string   $bookings_table Bookings table.
     * @param int[]    $guest_ids      Guest ids.
     * @param int|null $property_id    Optional property scope.
     *
     * @return array<int, array<string, mixed>>|mixed
     */
    private static function query_rows(object $wpdb, string $bookings_table, array $guest_ids, ?int $property_id)
    {
        return $wpdb->get_results($wpdb->prepare("SELECT b.guest_id,\n\t\t\t\t\tCOUNT(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN 1 END) AS total_stays,\n\t\t\t\t\tCASE WHEN %d = 1 THEN COALESCE(SUM(pay.net_cents), 0) ELSE NULL END AS revenue_cents,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN DATEDIFF(b.check_out, b.check_in) ELSE 0 END), 0) AS total_nights,\n\t\t\t\t\tMIN(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN b.check_in END) AS first_stay,\n\t\t\t\t\tMAX(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN b.check_in END) AS last_stay,\n\t\t\t\t\tSUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled\n\t\t\t\tFROM %i b\n\t\t\t\tLEFT JOIN (\n\t\t\t\t\tSELECT booking_id, property_id,\n\t\t\t\t\t\tSUM(CASE WHEN kind = 'refund' THEN -CAST(amount_cents AS SIGNED) ELSE CAST(amount_cents AS SIGNED) END) AS net_cents\n\t\t\t\t\tFROM %i WHERE property_id = %d AND deleted_at IS NULL AND status = 'succeeded'\n\t\t\t\t\tGROUP BY booking_id, property_id\n\t\t\t\t) pay ON pay.booking_id = b.id AND pay.property_id = b.property_id\n\t\t\t\tWHERE INSTR(CONCAT(',', %s, ','), CONCAT(',', CAST(b.guest_id AS CHAR), ',')) > 0 AND b.deleted_at IS NULL\n\t\t\t\t\tAND (%d = 0 OR b.property_id = %d)\n\t\t\t\tGROUP BY b.guest_id", null !== $property_id && $property_id > 0 ? 1 : 0, $bookings_table, $wpdb->prefix . 'amst_payments', $property_id ?? 0, \implode(',', $guest_ids), null !== $property_id && $property_id > 0 ? 1 : 0, null !== $property_id && $property_id > 0 ? $property_id : 0), \ARRAY_A);
    }
    /**
     * Merge one aggregate row into the keyed stats collection.
     *
     * @param array<int, GuestStats> $stats       Stats keyed by guest id.
     * @param array<string, mixed>   $row         Aggregate row.
     * @param int|null               $property_id Optional property scope.
     */
    private static function merge_row(array &$stats, array $row, ?int $property_id): void
    {
        $id = isset($row['guest_id']) ? (int) $row['guest_id'] : 0;
        if ($id < 1) {
            return;
        }
        $total_stays = (int) $row['total_stays'];
        $stats[$id] = new GuestStats($id, $property_id, $total_stays, isset($row['revenue_cents']) ? (int) $row['revenue_cents'] : null, (int) $row['total_nights'], $total_stays > 1, isset($row['first_stay']) ? (string) $row['first_stay'] : null, isset($row['last_stay']) ? (string) $row['last_stay'] : null, (int) $row['cancelled']);
    }
    /**
     * Normalize guest ids for lookup.
     *
     * @param array<int, int> $guest_ids Guest ids.
     *
     * @return int[]
     */
    private static function normalize_guest_ids(array $guest_ids): array
    {
        $ids = array();
        foreach ($guest_ids as $guest_id) {
            $id = (int) $guest_id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return \array_values($ids);
    }
    /**
     * Create zero-value stats rows.
     *
     * @param int[]    $guest_ids   Guest ids.
     * @param int|null $property_id Optional property scope.
     *
     * @return array<int, GuestStats>
     */
    private static function empty_stats_for_guest_ids(array $guest_ids, ?int $property_id): array
    {
        $stats = array();
        foreach ($guest_ids as $guest_id) {
            $stats[$guest_id] = new GuestStats($guest_id, $property_id, 0, null !== $property_id && $property_id > 0 ? 0 : null, 0, \false, null, null, 0);
        }
        return $stats;
    }
}
