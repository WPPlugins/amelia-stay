<?php

/**
 * Calendar booking rows intersecting actual demand ranges.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Calendar;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/** Reads ordered booking/payment rows without hydrating gap-only candidates. */
final class CalendarBookingEventQuery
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
     * Read each booking once, including checkout-day bars at range starts.
     *
     * @param int                                         $property_id Property scope.
     * @param string[]                                    $statuses Stored booking statuses, at most six.
     * @param array<int, array{from: string, to: string}> $ranges Half-open display or demand ranges.
     *
     * @return array<int, array<string, mixed>>
     * @throws RuntimeException When the booking query cannot be prepared.
     */
    public function run(int $property_id, array $statuses, array $ranges): array
    {
        if (array() === $ranges) {
            return array();
        }
        $wpdb = $this->wpdb;
        $parameters = \array_merge(array($wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_guests', $wpdb->prefix . 'amst_payments', $property_id, $wpdb->prefix . 'amst_booking_obligations', $property_id, $property_id), \array_pad($statuses, 6, '__none__'));
        foreach ($ranges as $range) {
            $parameters[] = $range['to'];
            $parameters[] = $range['from'];
        }
        $predicate = \implode(' OR ', \array_fill(0, \count($ranges), '(b.check_in < %s AND b.check_out >= %s)'));
        $query = "SELECT b.id, b.booking_number, b.accommodation_type_id, b.accommodation_id,\n\t\t\t\t\tb.guest_id, b.check_in, b.check_out, b.status, b.source,\n\t\t\t\t\tb.total_amount_cents, b.currency, b.hold_expires_at,\n\t\t\t\t\tg.first_name, g.last_name,\n\t\t\t\t\tCOALESCE(p.paid_amount_cents, 0) AS paid_amount_cents,\n\t\t\t\t\tCOALESCE(p.refunded_amount_cents, 0) AS refunded_amount_cents,\n\t\t\t\t\tCOALESCE(adj.adjustment_cents, 0) AS adjustment_cents\n\t\t\t\tFROM %i b\n\t\t\t\t\tLEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n\t\t\t\tLEFT JOIN (\n\t\t\t\t\tSELECT booking_id,\n\t\t\t\t\t\tSUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS paid_amount_cents,\n\t\t\t\t\t\tSUM(CASE WHEN kind = 'refund' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS refunded_amount_cents\n\t\t\t\t\tFROM %i WHERE property_id = %d AND deleted_at IS NULL GROUP BY booking_id\n\t\t\t\t) p ON p.booking_id = b.id\n\t\t\t\tLEFT JOIN (\n\t\t\t\t\tSELECT booking_id, SUM(amount_cents) AS adjustment_cents\n\t\t\t\t\tFROM %i WHERE property_id = %d AND kind = 'balance_adjustment' GROUP BY booking_id\n\t\t\t\t) adj ON adj.booking_id = b.id\n\t\t\t\t\tWHERE b.property_id = %d AND b.deleted_at IS NULL\n\t\t\t\t\t\tAND b.status IN (%s,%s,%s,%s,%s,%s)\n\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND (" . $predicate . ')
				ORDER BY b.check_in ASC, b.id ASC';
        $prepared = \call_user_func_array(array($wpdb, 'prepare'), \array_merge(array($query), $parameters));
        if (!\is_string($prepared)) {
            throw new RuntimeException('Could not prepare calendar booking event query.');
        }
        $rows = \call_user_func(array($wpdb, 'get_results'), $prepared, \ARRAY_A);
        return \is_array($rows) ? $rows : array();
    }
}
