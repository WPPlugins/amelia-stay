<?php

/**
 * Date bounds for property-wide calendar conflicts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
/**
 * Bounds conflict reads by actual demand intervals rather than a UI range or fixed horizon.
 */
final class CalendarConflictRangeQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Include booking buffers, unexpired checkout locks and blocks (except those of inactive rooms) across all dates.
     *
     * @param int $property_id Property scope.
     *
     * @return array<int, array{from: string, to: string}>
     */
    public function run(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT start_date AS date_from, end_date AS date_to FROM (\n\t\t\t\t\tSELECT DATE_SUB(b.check_in, INTERVAL t.buffer_nights_before DAY) AS start_date,\n\t\t\t\t\t\tDATE_ADD(b.check_out, INTERVAL t.buffer_nights_after DAY) AS end_date\n\t\t\t\t\tFROM %i b INNER JOIN %i t ON t.id = b.accommodation_type_id AND t.property_id = b.property_id\n\t\t\t\t\tWHERE b.property_id = %d AND b.deleted_at IS NULL AND t.deleted_at IS NULL AND t.status = 'active'\n\t\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in','checked_out')\n\t\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tUNION ALL\n\t\t\t\t\tSELECT l.check_in AS start_date, l.check_out AS end_date\n\t\t\t\t\tFROM %i l INNER JOIN %i t ON t.id = l.accommodation_type_id AND t.property_id = l.property_id\n\t\t\t\t\tWHERE l.property_id = %d AND l.expires_at > UTC_TIMESTAMP()\n\t\t\t\t\t\tAND (l.booking_id IS NULL OR EXISTS (SELECT 1 FROM %i b WHERE b.id = l.booking_id AND b.property_id = l.property_id AND b.status = 'pending' AND b.deleted_at IS NULL))\n\t\t\t\t\t\tAND t.deleted_at IS NULL AND t.status = 'active'\n\t\t\t\t\tUNION ALL\n\t\t\t\t\tSELECT k.external_check_in AS start_date, k.external_check_out AS end_date\n\t\t\t\t\tFROM %i k INNER JOIN %i t ON t.id = k.accommodation_type_id AND t.property_id = k.property_id\n\t\t\t\t\tWHERE k.property_id = %d AND t.deleted_at IS NULL AND t.status = 'active'\n\t\t\t\t\t\tAND (k.accommodation_id IS NULL OR EXISTS (SELECT 1 FROM %i r WHERE r.id = k.accommodation_id AND r.property_id = k.property_id AND r.status = 'active'))\n\t\t\t\t) demand ORDER BY start_date ASC, end_date ASC", $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_accommodation_types', $property_id, $wpdb->prefix . 'amst_booking_locks', $wpdb->prefix . 'amst_accommodation_types', $property_id, $wpdb->prefix . 'amst_bookings', $wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $wpdb->prefix . 'amst_accommodation_types', $property_id, $wpdb->prefix . 'amst_accommodations'), \ARRAY_A);
        return $this->merge_ranges(\is_array($rows) ? $rows : array());
    }
    /**
     * Merge overlapping demand while preserving gaps between sparse bookings.
     *
     * @param array<int, array<string, mixed>> $rows Ordered demand rows.
     *
     * @return array<int, array{from: string, to: string}>
     */
    private function merge_ranges(array $rows): array
    {
        $ranges = array();
        foreach ($rows as $row) {
            $from = (string) ($row['date_from'] ?? '');
            $to = (string) ($row['date_to'] ?? '');
            if ('' === $from || '' === $to || $from >= $to) {
                continue;
            }
            $last_index = \count($ranges) - 1;
            if (0 <= $last_index && $from <= $ranges[$last_index]['to']) {
                if ($to > $ranges[$last_index]['to']) {
                    $ranges[$last_index]['to'] = $to;
                }
                continue;
            }
            $ranges[] = array('from' => $from, 'to' => $to);
        }
        return $ranges;
    }
}
