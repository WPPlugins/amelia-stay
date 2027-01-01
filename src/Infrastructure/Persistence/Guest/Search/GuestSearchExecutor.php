<?php

/**
 * Guest list COUNT / SELECT queries.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest\Search;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Repository\GuestSearchCriteria;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
/**
 * Runs guest list search using static prepared SQL.
 *
 * Stay sorts and the repeat filter count booked stays (confirmed, checked-in and
 * checked-out bookings), the same scope as GuestStatsBatchQuery (AMST-391).
 */
final class GuestSearchExecutor
{
    /**
     * Total rows for the filter set.
     *
     * @param object              $wpdb           wpdb.
     * @param GuestSearchCriteria $criteria       Filters.
     * @param GuestMapper         $mapper         Mapper (encryption / fingerprint).
     * @param string              $guests_table   Guests table including prefix.
     * @param string              $bookings_table Bookings table including prefix.
     */
    public static function run_count(object $wpdb, GuestSearchCriteria $criteria, GuestMapper $mapper, string $guests_table, string $bookings_table): int
    {
        $bind = \AmeliaStay\Infrastructure\Persistence\Guest\Search\GuestSearchSqlBindings::from_criteria($criteria, $mapper, $wpdb);
        if (1 === (int) $bind['has_is_repeat']) {
            return self::run_count_with_repeat_join($wpdb, $guests_table, $bookings_table, $bind);
        }
        return self::run_count_without_repeat_join($wpdb, $guests_table, $bookings_table, $bind);
    }
    /**
     * Page of guest rows.
     *
     * @param object              $wpdb           wpdb.
     * @param GuestSearchCriteria $criteria       Filters and sort.
     * @param GuestMapper         $mapper         Mapper.
     * @param string              $guests_table   Guests table.
     * @param string              $bookings_table Bookings table.
     * @param int                 $per_page       Limit.
     * @param int                 $offset         Offset.
     *
     * @return array<int, array<string, mixed>>|mixed
     */
    public static function run_select(object $wpdb, GuestSearchCriteria $criteria, GuestMapper $mapper, string $guests_table, string $bookings_table, int $per_page, int $offset)
    {
        $bind = \AmeliaStay\Infrastructure\Persistence\Guest\Search\GuestSearchSqlBindings::from_criteria($criteria, $mapper, $wpdb);
        $order_kind = self::order_kind($criteria, $mapper);
        if (1 === (int) $bind['has_is_repeat']) {
            return self::run_select_with_repeat_join($wpdb, $guests_table, $bookings_table, $bind, $order_kind, $per_page, $offset);
        }
        return self::run_select_without_repeat_join($wpdb, $guests_table, $bookings_table, $bind, $order_kind, $per_page, $offset);
    }
    /**
     * Map sort field and direction to integer 0–5 for ORDER BY CASE branches.
     *
     * When PII encryption is enabled for writes, ordering by encrypted
     * `last_name` or `email` is meaningless; fall back to `created_at` using the
     * same ascending/descending intent.
     *
     * @param GuestSearchCriteria $criteria List criteria.
     * @param GuestMapper         $mapper   Mapper (encryption flag).
     */
    public static function order_kind(GuestSearchCriteria $criteria, GuestMapper $mapper): int
    {
        $by = \strtolower($criteria->order_by);
        $asc = 'asc' === \strtolower($criteria->order_dir);
        if ($mapper->encryption_enabled_for_write() && self::is_encrypted_sort_field($by)) {
            return $asc ? 0 : 1;
        }
        $base_order = self::order_branch_map()[$by] ?? 0;
        return $asc ? $base_order : $base_order + 1;
    }
    /**
     * Fields stored encrypted where lexical sort is not meaningful.
     *
     * @param string $order_by Field key.
     */
    private static function is_encrypted_sort_field(string $order_by): bool
    {
        return 'last_name' === $order_by || 'email' === $order_by;
    }
    /**
     * ORDER BY branch base indexes (ascending); descending is +1.
     *
     * @return array<string, int>
     */
    private static function order_branch_map(): array
    {
        return array('created_at' => 0, 'last_name' => 2, 'email' => 4, 'total_stays' => 6, 'total_nights' => 8, 'total_revenue' => 10, 'first_stay_date' => 12, 'last_stay_date' => 14);
    }
    /**
     * COUNT with repeat-guest join.
     *
     * @param object                    $wpdb           wpdb.
     * @param string                    $guests_table   Guests table.
     * @param string                    $bookings_table Bookings table.
     * @param array<string, int|string> $bind           Bindings.
     */
    private static function run_count_with_repeat_join(object $wpdb, string $guests_table, string $bookings_table, array $bind): int
    {
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*)
				FROM %i g
				LEFT JOIN (
					SELECT guest_id, COUNT(*) AS stay_count
					FROM %i
					WHERE deleted_at IS NULL AND status IN (%s, %s, %s) AND (%d = 0 OR property_id = %d)
					GROUP BY guest_id
				) repeat_counts ON repeat_counts.guest_id = g.id
				WHERE g.deleted_at IS NULL
					AND (%d = 0 OR g.residence_country_code = %s)
					AND (%d = 0 OR g.nationality_code = %s)
					AND (%d = 0 OR (%d = 1 AND g.email_fingerprint = %s) OR (%d = 2 AND g.city LIKE %s) OR (%d = 3 AND (g.first_name LIKE %s OR g.last_name LIKE %s OR g.email LIKE %s OR CONCAT_WS(\' \', g.first_name, g.last_name) LIKE %s OR (%s <> \'\' AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(g.phone, \' \', \'\'), \'+\', \'\'), \'-\', \'\'), \'(\', \'\'), \')\', \'\'), \'.\', \'\') LIKE %s))))
					AND (%d = 0 OR EXISTS (
						SELECT 1 FROM %i b
						WHERE b.guest_id = g.id
							AND b.deleted_at IS NULL
							AND b.status <> %s AND b.status <> %s
							AND (%d = 0 OR b.property_id = %d)
							AND (%d = 0 OR b.check_in >= %s)
							AND (%d = 0 OR b.check_in <= %s)
							AND (%d = 0 OR b.check_out >= %s)
							AND (%d = 0 OR b.check_out <= %s)
					))
					AND (%d = 0 OR (%d = 1 AND COALESCE(repeat_counts.stay_count, 0) > 1) OR (%d = 0 AND COALESCE(repeat_counts.stay_count, 0) <= 1))', $guests_table, $bookings_table, 'confirmed', 'checked_in', 'checked_out', $bind['has_property'], $bind['property_id'], $bind['has_residence'], $bind['residence'], $bind['has_nationality'], $bind['nationality'], $bind['search_mode'], $bind['search_mode'], $bind['email_fingerprint'], $bind['search_mode'], $bind['like'], $bind['search_mode'], $bind['like'], $bind['like'], $bind['like'], $bind['like'], $bind['phone_like'], $bind['phone_like'], $bind['has_booking_dates'], $bookings_table, $bind['cancelled'], $bind['no_show'], $bind['has_property'], $bind['property_id'], $bind['has_check_in_from'], $bind['check_in_from'], $bind['has_check_in_to'], $bind['check_in_to'], $bind['has_check_out_from'], $bind['check_out_from'], $bind['has_check_out_to'], $bind['check_out_to'], $bind['has_is_repeat'], $bind['is_repeat_value'], $bind['is_repeat_value']));
    }
    /**
     * COUNT without repeat-guest join.
     *
     * @param object                    $wpdb           wpdb.
     * @param string                    $guests_table   Guests table.
     * @param string                    $bookings_table Bookings table.
     * @param array<string, int|string> $bind           Bindings.
     */
    private static function run_count_without_repeat_join(object $wpdb, string $guests_table, string $bookings_table, array $bind): int
    {
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*)
				FROM %i g
				WHERE g.deleted_at IS NULL
					AND (%d = 0 OR g.residence_country_code = %s)
					AND (%d = 0 OR g.nationality_code = %s)
					AND (%d = 0 OR (%d = 1 AND g.email_fingerprint = %s) OR (%d = 2 AND g.city LIKE %s) OR (%d = 3 AND (g.first_name LIKE %s OR g.last_name LIKE %s OR g.email LIKE %s OR CONCAT_WS(\' \', g.first_name, g.last_name) LIKE %s OR (%s <> \'\' AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(g.phone, \' \', \'\'), \'+\', \'\'), \'-\', \'\'), \'(\', \'\'), \')\', \'\'), \'.\', \'\') LIKE %s))))
					AND (%d = 0 OR EXISTS (
						SELECT 1 FROM %i b
						WHERE b.guest_id = g.id
							AND b.deleted_at IS NULL
							AND b.status <> %s AND b.status <> %s
							AND (%d = 0 OR b.property_id = %d)
							AND (%d = 0 OR b.check_in >= %s)
							AND (%d = 0 OR b.check_in <= %s)
							AND (%d = 0 OR b.check_out >= %s)
							AND (%d = 0 OR b.check_out <= %s)
					))', $guests_table, $bind['has_residence'], $bind['residence'], $bind['has_nationality'], $bind['nationality'], $bind['search_mode'], $bind['search_mode'], $bind['email_fingerprint'], $bind['search_mode'], $bind['like'], $bind['search_mode'], $bind['like'], $bind['like'], $bind['like'], $bind['like'], $bind['phone_like'], $bind['phone_like'], $bind['has_booking_dates'], $bookings_table, $bind['cancelled'], $bind['no_show'], $bind['has_property'], $bind['property_id'], $bind['has_check_in_from'], $bind['check_in_from'], $bind['has_check_in_to'], $bind['check_in_to'], $bind['has_check_out_from'], $bind['check_out_from'], $bind['has_check_out_to'], $bind['check_out_to']));
    }
    /**
     * SELECT page with repeat-guest join.
     *
     * @param object                    $wpdb           wpdb.
     * @param string                    $guests_table   Guests table.
     * @param string                    $bookings_table Bookings table.
     * @param array<string, int|string> $bind           Bindings.
     * @param int                       $order_kind     Sort branch selector.
     * @param int                       $per_page       Limit.
     * @param int                       $offset         Offset.
     *
     * @return array<int, array<string, mixed>>|mixed
     */
    private static function run_select_with_repeat_join(object $wpdb, string $guests_table, string $bookings_table, array $bind, int $order_kind, int $per_page, int $offset)
    {
        return $wpdb->get_results($wpdb->prepare('SELECT g.* FROM %i g
				LEFT JOIN (SELECT guest_id, COUNT(*) AS stay_count FROM %i WHERE deleted_at IS NULL AND status IN (%s, %s, %s) AND (%d = 0 OR property_id = %d) GROUP BY guest_id) repeat_counts ON repeat_counts.guest_id = g.id
				LEFT JOIN (SELECT b.guest_id,
                    COUNT(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN 1 END) AS total_stays,
                    COALESCE(SUM(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN DATEDIFF(b.check_out, b.check_in) ELSE 0 END), 0) AS total_nights,
                    COALESCE(SUM(pay.net_cents), 0) AS total_revenue,
                    MIN(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN b.check_in END) AS first_stay_date,
                    MAX(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN b.check_in END) AS last_stay_date
                    FROM %i b LEFT JOIN (
                        SELECT booking_id, property_id, SUM(CASE WHEN kind = \'refund\' THEN -CAST(amount_cents AS SIGNED) ELSE CAST(amount_cents AS SIGNED) END) AS net_cents
                        FROM %i WHERE property_id = %d AND deleted_at IS NULL AND status = \'succeeded\' GROUP BY booking_id, property_id
                    ) pay ON pay.booking_id = b.id AND pay.property_id = b.property_id
                    WHERE b.deleted_at IS NULL AND (%d = 0 OR b.property_id = %d) GROUP BY b.guest_id) stats ON stats.guest_id = g.id
				WHERE g.deleted_at IS NULL AND (%d = 0 OR g.residence_country_code = %s) AND (%d = 0 OR g.nationality_code = %s)
				AND (%d = 0 OR (%d = 1 AND g.email_fingerprint = %s) OR (%d = 2 AND g.city LIKE %s) OR (%d = 3 AND (g.first_name LIKE %s OR g.last_name LIKE %s OR g.email LIKE %s OR CONCAT_WS(\' \', g.first_name, g.last_name) LIKE %s OR (%s <> \'\' AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(g.phone, \' \', \'\'), \'+\', \'\'), \'-\', \'\'), \'(\', \'\'), \')\', \'\'), \'.\', \'\') LIKE %s))))
				AND (%d = 0 OR EXISTS (SELECT 1 FROM %i b WHERE b.guest_id = g.id AND b.deleted_at IS NULL AND b.status <> %s AND b.status <> %s AND (%d = 0 OR b.property_id = %d) AND (%d = 0 OR b.check_in >= %s) AND (%d = 0 OR b.check_in <= %s) AND (%d = 0 OR b.check_out >= %s) AND (%d = 0 OR b.check_out <= %s)))
				AND (%d = 0 OR (%d = 1 AND COALESCE(repeat_counts.stay_count, 0) > 1) OR (%d = 0 AND COALESCE(repeat_counts.stay_count, 0) <= 1))
				ORDER BY CASE WHEN %d = 0 THEN g.created_at END ASC, CASE WHEN %d = 1 THEN g.created_at END DESC, CASE WHEN %d = 2 THEN g.last_name END ASC, CASE WHEN %d = 3 THEN g.last_name END DESC, CASE WHEN %d = 4 THEN g.email END ASC, CASE WHEN %d = 5 THEN g.email END DESC, CASE WHEN %d = 6 THEN COALESCE(stats.total_stays, 0) END ASC, CASE WHEN %d = 7 THEN COALESCE(stats.total_stays, 0) END DESC, CASE WHEN %d = 8 THEN COALESCE(stats.total_nights, 0) END ASC, CASE WHEN %d = 9 THEN COALESCE(stats.total_nights, 0) END DESC, CASE WHEN %d = 10 THEN COALESCE(stats.total_revenue, 0) END ASC, CASE WHEN %d = 11 THEN COALESCE(stats.total_revenue, 0) END DESC, CASE WHEN %d = 12 THEN COALESCE(stats.first_stay_date, \'0000-00-00\') END ASC, CASE WHEN %d = 13 THEN COALESCE(stats.first_stay_date, \'0000-00-00\') END DESC, CASE WHEN %d = 14 THEN COALESCE(stats.last_stay_date, \'0000-00-00\') END ASC, CASE WHEN %d = 15 THEN COALESCE(stats.last_stay_date, \'0000-00-00\') END DESC, g.id ASC
				LIMIT %d OFFSET %d', $guests_table, $bookings_table, 'confirmed', 'checked_in', 'checked_out', $bind['has_property'], $bind['property_id'], $bookings_table, $wpdb->prefix . 'amst_payments', $bind['property_id'], $bind['has_property'], $bind['property_id'], $bind['has_residence'], $bind['residence'], $bind['has_nationality'], $bind['nationality'], $bind['search_mode'], $bind['search_mode'], $bind['email_fingerprint'], $bind['search_mode'], $bind['like'], $bind['search_mode'], $bind['like'], $bind['like'], $bind['like'], $bind['like'], $bind['phone_like'], $bind['phone_like'], $bind['has_booking_dates'], $bookings_table, $bind['cancelled'], $bind['no_show'], $bind['has_property'], $bind['property_id'], $bind['has_check_in_from'], $bind['check_in_from'], $bind['has_check_in_to'], $bind['check_in_to'], $bind['has_check_out_from'], $bind['check_out_from'], $bind['has_check_out_to'], $bind['check_out_to'], $bind['has_is_repeat'], $bind['is_repeat_value'], $bind['is_repeat_value'], $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $per_page, $offset), \ARRAY_A);
    }
    /**
     * SELECT page without repeat-guest join.
     *
     * @param object                    $wpdb           wpdb.
     * @param string                    $guests_table   Guests table.
     * @param string                    $bookings_table Bookings table.
     * @param array<string, int|string> $bind           Bindings.
     * @param int                       $order_kind     Sort branch selector.
     * @param int                       $per_page       Limit.
     * @param int                       $offset         Offset.
     *
     * @return array<int, array<string, mixed>>|mixed
     */
    private static function run_select_without_repeat_join(object $wpdb, string $guests_table, string $bookings_table, array $bind, int $order_kind, int $per_page, int $offset)
    {
        return $wpdb->get_results($wpdb->prepare('SELECT g.* FROM %i g
				LEFT JOIN (SELECT b.guest_id,
                    COUNT(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN 1 END) AS total_stays,
                    COALESCE(SUM(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN DATEDIFF(b.check_out, b.check_in) ELSE 0 END), 0) AS total_nights,
                    COALESCE(SUM(pay.net_cents), 0) AS total_revenue,
                    MIN(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN b.check_in END) AS first_stay_date,
                    MAX(CASE WHEN b.status IN (\'confirmed\', \'checked_in\', \'checked_out\') THEN b.check_in END) AS last_stay_date
                    FROM %i b LEFT JOIN (
                        SELECT booking_id, property_id, SUM(CASE WHEN kind = \'refund\' THEN -CAST(amount_cents AS SIGNED) ELSE CAST(amount_cents AS SIGNED) END) AS net_cents
                        FROM %i WHERE property_id = %d AND deleted_at IS NULL AND status = \'succeeded\' GROUP BY booking_id, property_id
                    ) pay ON pay.booking_id = b.id AND pay.property_id = b.property_id
                    WHERE b.deleted_at IS NULL AND (%d = 0 OR b.property_id = %d) GROUP BY b.guest_id) stats ON stats.guest_id = g.id
				WHERE g.deleted_at IS NULL AND (%d = 0 OR g.residence_country_code = %s) AND (%d = 0 OR g.nationality_code = %s)
				AND (%d = 0 OR (%d = 1 AND g.email_fingerprint = %s) OR (%d = 2 AND g.city LIKE %s) OR (%d = 3 AND (g.first_name LIKE %s OR g.last_name LIKE %s OR g.email LIKE %s OR CONCAT_WS(\' \', g.first_name, g.last_name) LIKE %s OR (%s <> \'\' AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(g.phone, \' \', \'\'), \'+\', \'\'), \'-\', \'\'), \'(\', \'\'), \')\', \'\'), \'.\', \'\') LIKE %s))))
				AND (%d = 0 OR EXISTS (SELECT 1 FROM %i b WHERE b.guest_id = g.id AND b.deleted_at IS NULL AND b.status <> %s AND b.status <> %s AND (%d = 0 OR b.property_id = %d) AND (%d = 0 OR b.check_in >= %s) AND (%d = 0 OR b.check_in <= %s) AND (%d = 0 OR b.check_out >= %s) AND (%d = 0 OR b.check_out <= %s)))
				ORDER BY CASE WHEN %d = 0 THEN g.created_at END ASC, CASE WHEN %d = 1 THEN g.created_at END DESC, CASE WHEN %d = 2 THEN g.last_name END ASC, CASE WHEN %d = 3 THEN g.last_name END DESC, CASE WHEN %d = 4 THEN g.email END ASC, CASE WHEN %d = 5 THEN g.email END DESC, CASE WHEN %d = 6 THEN COALESCE(stats.total_stays, 0) END ASC, CASE WHEN %d = 7 THEN COALESCE(stats.total_stays, 0) END DESC, CASE WHEN %d = 8 THEN COALESCE(stats.total_nights, 0) END ASC, CASE WHEN %d = 9 THEN COALESCE(stats.total_nights, 0) END DESC, CASE WHEN %d = 10 THEN COALESCE(stats.total_revenue, 0) END ASC, CASE WHEN %d = 11 THEN COALESCE(stats.total_revenue, 0) END DESC, CASE WHEN %d = 12 THEN COALESCE(stats.first_stay_date, \'0000-00-00\') END ASC, CASE WHEN %d = 13 THEN COALESCE(stats.first_stay_date, \'0000-00-00\') END DESC, CASE WHEN %d = 14 THEN COALESCE(stats.last_stay_date, \'0000-00-00\') END ASC, CASE WHEN %d = 15 THEN COALESCE(stats.last_stay_date, \'0000-00-00\') END DESC, g.id ASC
				LIMIT %d OFFSET %d', $guests_table, $bookings_table, $wpdb->prefix . 'amst_payments', $bind['property_id'], $bind['has_property'], $bind['property_id'], $bind['has_residence'], $bind['residence'], $bind['has_nationality'], $bind['nationality'], $bind['search_mode'], $bind['search_mode'], $bind['email_fingerprint'], $bind['search_mode'], $bind['like'], $bind['search_mode'], $bind['like'], $bind['like'], $bind['like'], $bind['like'], $bind['phone_like'], $bind['phone_like'], $bind['has_booking_dates'], $bookings_table, $bind['cancelled'], $bind['no_show'], $bind['has_property'], $bind['property_id'], $bind['has_check_in_from'], $bind['check_in_from'], $bind['has_check_in_to'], $bind['check_in_to'], $bind['has_check_out_from'], $bind['check_out_from'], $bind['has_check_out_to'], $bind['check_out_to'], $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $order_kind, $per_page, $offset), \ARRAY_A);
    }
}
