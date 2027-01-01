<?php

/**
 * Booking search SQL gateway for wpdb.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Repository\BookingSearchCriteria;
/**
 * Executes count/select queries for booking search endpoints.
 */
final class WpdbBookingSearchGateway
{
    /**
     * WordPress database abstraction.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully-qualified bookings table.
     *
     * @var string
     */
    private string $bookings_table;
    /**
     * Constructor.
     *
     * @param object $wpdb           WordPress DB abstraction.
     * @param string $bookings_table Fully-qualified bookings table.
     */
    public function __construct(object $wpdb, string $bookings_table)
    {
        $this->wpdb = $wpdb;
        $this->bookings_table = $bookings_table;
    }
    /**
     * Run COUNT for booking search criteria.
     *
     * @param BookingSearchCriteria $criteria Search criteria.
     */
    public function run_count(BookingSearchCriteria $criteria): int
    {
        $wpdb = $this->wpdb;
        $guest_id = null !== $criteria->guest_id ? (int) $criteria->guest_id : 0;
        $status = null !== $criteria->status && '' !== $criteria->status ? $criteria->status : '';
        $from = null !== $criteria->check_in_from && '' !== $criteria->check_in_from ? $criteria->check_in_from : '';
        $to = null !== $criteria->check_in_to && '' !== $criteria->check_in_to ? $criteria->check_in_to : '';
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i
				WHERE deleted_at IS NULL
				AND property_id = %d
				AND ( %d = 0 OR guest_id = %d )
				AND ( %s = %s OR status = %s )
				AND ( %s = %s OR check_in >= NULLIF( %s, \'\' ) )
				AND ( %s = %s OR check_in <= NULLIF( %s, \'\' ) )', $this->bookings_table, $criteria->property_id, $guest_id, $guest_id, '', $status, $status, '', $from, $from, '', $to, $to));
    }
    /**
     * Run SELECT for booking search criteria with ordering and paging.
     *
     * @param BookingSearchCriteria $criteria Search criteria.
     * @param int                   $limit    Page size.
     * @param int                   $offset   Offset.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function run_select(BookingSearchCriteria $criteria, int $limit, int $offset): ?array
    {
        $allowed_order_columns = array('created_at' => 'created_at', 'check_in' => 'check_in', 'booking_number' => 'booking_number', 'status' => 'status', 'total_amount_cents' => 'total_amount_cents');
        $order_column = $allowed_order_columns[$criteria->order_by] ?? 'created_at';
        if ('asc' === \strtolower($criteria->order_dir)) {
            return $this->run_select_asc($criteria, $order_column, $limit, $offset);
        }
        return $this->run_select_desc($criteria, $order_column, $limit, $offset);
    }
    /**
     * Run SELECT sorted ascending.
     *
     * @param BookingSearchCriteria $criteria     Search criteria.
     * @param string                $order_column Safe order column.
     * @param int                   $limit        Page size.
     * @param int                   $offset       Offset.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function run_select_asc(BookingSearchCriteria $criteria, string $order_column, int $limit, int $offset): ?array
    {
        $wpdb = $this->wpdb;
        $guest_id = null !== $criteria->guest_id ? (int) $criteria->guest_id : 0;
        $status = null !== $criteria->status && '' !== $criteria->status ? $criteria->status : '';
        $from = null !== $criteria->check_in_from && '' !== $criteria->check_in_from ? $criteria->check_in_from : '';
        $to = null !== $criteria->check_in_to && '' !== $criteria->check_in_to ? $criteria->check_in_to : '';
        return $wpdb->get_results($wpdb->prepare('SELECT * FROM %i
				WHERE deleted_at IS NULL
				AND property_id = %d
				AND ( %d = 0 OR guest_id = %d )
				AND ( %s = %s OR status = %s )
				AND ( %s = %s OR check_in >= NULLIF( %s, \'\' ) )
				AND ( %s = %s OR check_in <= NULLIF( %s, \'\' ) )
				ORDER BY %i ASC
				LIMIT %d OFFSET %d', $this->bookings_table, $criteria->property_id, $guest_id, $guest_id, '', $status, $status, '', $from, $from, '', $to, $to, $order_column, $limit, $offset), \ARRAY_A);
    }
    /**
     * Run SELECT sorted descending.
     *
     * @param BookingSearchCriteria $criteria     Search criteria.
     * @param string                $order_column Safe order column.
     * @param int                   $limit        Page size.
     * @param int                   $offset       Offset.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function run_select_desc(BookingSearchCriteria $criteria, string $order_column, int $limit, int $offset): ?array
    {
        $wpdb = $this->wpdb;
        $guest_id = null !== $criteria->guest_id ? (int) $criteria->guest_id : 0;
        $status = null !== $criteria->status && '' !== $criteria->status ? $criteria->status : '';
        $from = null !== $criteria->check_in_from && '' !== $criteria->check_in_from ? $criteria->check_in_from : '';
        $to = null !== $criteria->check_in_to && '' !== $criteria->check_in_to ? $criteria->check_in_to : '';
        return $wpdb->get_results($wpdb->prepare('SELECT * FROM %i
				WHERE deleted_at IS NULL
				AND property_id = %d
				AND ( %d = 0 OR guest_id = %d )
				AND ( %s = %s OR status = %s )
				AND ( %s = %s OR check_in >= NULLIF( %s, \'\' ) )
				AND ( %s = %s OR check_in <= NULLIF( %s, \'\' ) )
				ORDER BY %i DESC
				LIMIT %d OFFSET %d', $this->bookings_table, $criteria->property_id, $guest_id, $guest_id, '', $status, $status, '', $from, $from, '', $to, $to, $order_column, $limit, $offset), \ARRAY_A);
    }
}
