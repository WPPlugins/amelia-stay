<?php

/**
 * Prepared SQL shared by booking pages and counts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
use RuntimeException;
/** Filters payment state and views before applying LIMIT. */
final class BookingListSql
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Read a stable, bounded batch.
     *
     * @param BookingListCriteria $criteria Filters.
     * @param int                 $limit Batch size.
     * @param int                 $offset Offset.
     * @return array<int,array<string,mixed>>
     */
    public function rows(BookingListCriteria $criteria, int $limit, int $offset): array
    {
        switch ($criteria->view()) {
            case 'in_house':
            case 'past':
                $sort = 'check_out';
                break;
            case 'needs_action':
                $sort = 'urgency';
                break;
            default:
                $sort = 'check_in';
                break;
        }
        $direction = $criteria->filters['order_dir'] ?? (in_array($criteria->view(), array('upcoming', 'in_house', 'needs_action'), \true) ? 'asc' : 'desc');
        if ('upcoming' === $criteria->view()) {
            $sort = 'check_in';
            $direction = 'asc';
        }
        $column = in_array($sort, BookingListCriteria::SORTS, \true) ? $sort : 'check_in';
        $column = array('guest' => 'booking_number', 'urgency' => 'check_in', 'total_cents' => 'total_amount_cents')[$column] ?? $column;
        $args = array_merge($this->bindings($criteria), array($sort, $column, $limit, $offset, implode(',', $criteria->guest_order)));
        $rows = 'asc' === strtolower($direction) ? $this->ascending($args) : $this->descending($args);
        $this->assert_query();
        return $rows ?? array();
    }
    /**
     * Read a page in stable order.
     *
     * @param array<int,int|string> $args Prepared bindings.
     * @return array<int,array<string,mixed>>|null
     */
    private function ascending(array $args): ?array
    {
        $wpdb = $this->wpdb;
        return $wpdb->get_results($wpdb->prepare("SELECT b.* FROM ( SELECT totals.*, CASE\n WHEN net_collected > GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) THEN 'refund_due'\n WHEN paid > 0 AND refunded >= paid AND (status NOT IN ('cancelled','no_show') OR GREATEST(0, fee_cents - adjustment_cents) = 0) THEN 'refunded'\n WHEN paid = 0 AND GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) = 0 THEN 'no_payment'\n WHEN paid > 0 AND net_collected >= GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) THEN 'paid_in_full'\n WHEN pending_count > 0 THEN 'payment_pending'\n WHEN status NOT IN ('cancelled','no_show') AND deposit_amount_cents > 0 AND net_collected < deposit_amount_cents THEN 'deposit_due'\n WHEN status NOT IN ('cancelled','no_show') AND deposit_amount_cents > 0 AND net_collected = deposit_amount_cents AND net_collected < total_amount_cents THEN 'deposit_held'\n WHEN net_collected > 0 THEN 'partially_paid'\n ELSE 'unpaid' END AS payment_state FROM ( SELECT b.*, CASE WHEN b.status IN ('cancelled','no_show') THEN (\n SELECT COALESCE(SUM(fee.amount_cents), 0)\n FROM %i fee WHERE fee.property_id = b.property_id AND fee.booking_id = b.id AND fee.kind <> 'balance_adjustment') ELSE 0 END AS fee_cents, (\n SELECT COALESCE(SUM(adj.amount_cents), 0)\n FROM %i adj WHERE adj.property_id = b.property_id AND adj.booking_id = b.id AND adj.kind = 'balance_adjustment') AS adjustment_cents, g.first_name, g.last_name, g.email, g.pii_encrypted, t.name AS accommodation_type_name, a.accommodation_number, COALESCE(p.paid,0) AS paid, COALESCE(p.refunded,0) AS refunded, COALESCE(p.retained,0) AS retained, COALESCE(p.pending_count,0) AS pending_count, GREATEST(0, COALESCE(p.paid,0) - COALESCE(p.refunded,0)) AS net_collected FROM %i b\n LEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n LEFT JOIN %i t ON t.id = b.accommodation_type_id AND t.property_id = b.property_id\n LEFT JOIN %i a ON a.id = b.accommodation_id AND a.property_id = b.property_id LEFT JOIN ( SELECT booking_id, SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS paid, SUM(CASE WHEN kind = 'refund' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS refunded, SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN retained_amount_cents ELSE 0 END) AS retained, SUM(CASE WHEN kind = 'payment' AND status = 'pending' AND method NOT IN ('cash','external_terminal','bank_transfer') THEN 1 ELSE 0 END) AS pending_count FROM %i WHERE property_id = %d AND deleted_at IS NULL GROUP BY booking_id ) p ON p.booking_id = b.id\n WHERE b.property_id = %d AND b.deleted_at IS NULL ) totals) b\nWHERE (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.status, ',')))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.accommodation_type_id, ',')))\nAND (%d = 0 OR b.guest_id = %d)\nAND (%s = '' OR (%s = 'stay' AND b.check_out > NULLIF(%s, '')) OR (%s != 'stay' AND b.%i >= NULLIF(%s, '')))\nAND (%s = '' OR (%s = 'stay' AND b.check_in <= NULLIF(%s, '')) OR (%s = 'created_at' AND b.created_at < NULLIF(%s, '')) OR (%s NOT IN ('stay','created_at') AND b.%i <= NULLIF(%s, '')))\nAND (%s = '' OR b.booking_number LIKE %s OR b.pii_encrypted = 1 OR CONCAT_WS(' ', b.first_name, b.last_name) LIKE %s OR b.email LIKE %s)\nAND (%s = 'all' OR (%s = 'upcoming' AND b.status IN ('pending','tentative','confirmed') AND b.check_in >= %s AND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > %s)) OR (%s = 'in_house' AND b.status = 'checked_in') OR (%s = 'past' AND b.status IN ('checked_out','no_show')) OR (%s = 'needs_action' AND INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ','))))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.payment_state, ',')))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.source, ',')))\nAND (%d = 0 OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ','))) ORDER BY\nCASE WHEN %s = 'urgency' THEN INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ',')) ELSE 0 END ASC,\nCASE WHEN %s = 'urgency' THEN b.check_in ELSE '' END ASC,\nCASE WHEN %s = 'guest' THEN INSTR(CONCAT(',', %s, ','), CONCAT(',', b.guest_id, ',')) ELSE 0 END ASC,\nb.%i ASC, b.id ASC LIMIT %d OFFSET %d", $wpdb->prefix . 'amst_booking_obligations', $wpdb->prefix . 'amst_booking_obligations', $args[0], $args[1], $args[2], $args[3], $args[4], $args[5], $args[5], $args[6], $args[6], $args[7], $args[7], $args[8], $args[8], $args[11], $args[9], $args[11], $args[9], $args[10], $args[11], $args[12], $args[9], $args[12], $args[9], $args[12], $args[9], $args[10], $args[12], $args[13], $args[14], $args[14], $args[14], $args[15], $args[15], $args[16], $args[17], $args[15], $args[15], $args[15], $args[18], $args[19], $args[19], $args[20], $args[20], $args[21], $args[18], $args[22], $args[18], $args[22], $args[22], $args[26], $args[23], $args[24], $args[25]), \ARRAY_A);
    }
    /**
     * Read a page in stable order.
     *
     * @param array<int,int|string> $args Prepared bindings.
     * @return array<int,array<string,mixed>>|null
     */
    private function descending(array $args): ?array
    {
        $wpdb = $this->wpdb;
        return $wpdb->get_results($wpdb->prepare("SELECT b.* FROM ( SELECT totals.*, CASE\n WHEN net_collected > GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) THEN 'refund_due'\n WHEN paid > 0 AND refunded >= paid AND (status NOT IN ('cancelled','no_show') OR GREATEST(0, fee_cents - adjustment_cents) = 0) THEN 'refunded'\n WHEN paid = 0 AND GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) = 0 THEN 'no_payment'\n WHEN paid > 0 AND net_collected >= GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) THEN 'paid_in_full'\n WHEN pending_count > 0 THEN 'payment_pending'\n WHEN status NOT IN ('cancelled','no_show') AND deposit_amount_cents > 0 AND net_collected < deposit_amount_cents THEN 'deposit_due'\n WHEN status NOT IN ('cancelled','no_show') AND deposit_amount_cents > 0 AND net_collected = deposit_amount_cents AND net_collected < total_amount_cents THEN 'deposit_held'\n WHEN net_collected > 0 THEN 'partially_paid'\n ELSE 'unpaid' END AS payment_state FROM ( SELECT b.*, CASE WHEN b.status IN ('cancelled','no_show') THEN (\n SELECT COALESCE(SUM(fee.amount_cents), 0)\n FROM %i fee WHERE fee.property_id = b.property_id AND fee.booking_id = b.id AND fee.kind <> 'balance_adjustment') ELSE 0 END AS fee_cents, (\n SELECT COALESCE(SUM(adj.amount_cents), 0)\n FROM %i adj WHERE adj.property_id = b.property_id AND adj.booking_id = b.id AND adj.kind = 'balance_adjustment') AS adjustment_cents, g.first_name, g.last_name, g.email, g.pii_encrypted, t.name AS accommodation_type_name, a.accommodation_number, COALESCE(p.paid,0) AS paid, COALESCE(p.refunded,0) AS refunded, COALESCE(p.retained,0) AS retained, COALESCE(p.pending_count,0) AS pending_count, GREATEST(0, COALESCE(p.paid,0) - COALESCE(p.refunded,0)) AS net_collected FROM %i b\n LEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n LEFT JOIN %i t ON t.id = b.accommodation_type_id AND t.property_id = b.property_id\n LEFT JOIN %i a ON a.id = b.accommodation_id AND a.property_id = b.property_id LEFT JOIN ( SELECT booking_id, SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS paid, SUM(CASE WHEN kind = 'refund' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS refunded, SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN retained_amount_cents ELSE 0 END) AS retained, SUM(CASE WHEN kind = 'payment' AND status = 'pending' AND method NOT IN ('cash','external_terminal','bank_transfer') THEN 1 ELSE 0 END) AS pending_count FROM %i WHERE property_id = %d AND deleted_at IS NULL GROUP BY booking_id ) p ON p.booking_id = b.id\n WHERE b.property_id = %d AND b.deleted_at IS NULL ) totals) b\nWHERE (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.status, ',')))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.accommodation_type_id, ',')))\nAND (%d = 0 OR b.guest_id = %d)\nAND (%s = '' OR (%s = 'stay' AND b.check_out > NULLIF(%s, '')) OR (%s != 'stay' AND b.%i >= NULLIF(%s, '')))\nAND (%s = '' OR (%s = 'stay' AND b.check_in <= NULLIF(%s, '')) OR (%s = 'created_at' AND b.created_at < NULLIF(%s, '')) OR (%s NOT IN ('stay','created_at') AND b.%i <= NULLIF(%s, '')))\nAND (%s = '' OR b.booking_number LIKE %s OR b.pii_encrypted = 1 OR CONCAT_WS(' ', b.first_name, b.last_name) LIKE %s OR b.email LIKE %s)\nAND (%s = 'all' OR (%s = 'upcoming' AND b.status IN ('pending','tentative','confirmed') AND b.check_in >= %s AND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > %s)) OR (%s = 'in_house' AND b.status = 'checked_in') OR (%s = 'past' AND b.status IN ('checked_out','no_show')) OR (%s = 'needs_action' AND INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ','))))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.payment_state, ',')))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.source, ',')))\nAND (%d = 0 OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ','))) ORDER BY\nCASE WHEN %s = 'urgency' THEN INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ',')) ELSE 0 END ASC,\nCASE WHEN %s = 'urgency' THEN b.check_in ELSE '' END ASC,\nCASE WHEN %s = 'guest' THEN INSTR(CONCAT(',', %s, ','), CONCAT(',', b.guest_id, ',')) ELSE 0 END DESC,\nb.%i DESC, b.id DESC LIMIT %d OFFSET %d", $wpdb->prefix . 'amst_booking_obligations', $wpdb->prefix . 'amst_booking_obligations', $args[0], $args[1], $args[2], $args[3], $args[4], $args[5], $args[5], $args[6], $args[6], $args[7], $args[7], $args[8], $args[8], $args[11], $args[9], $args[11], $args[9], $args[10], $args[11], $args[12], $args[9], $args[12], $args[9], $args[12], $args[9], $args[10], $args[12], $args[13], $args[14], $args[14], $args[14], $args[15], $args[15], $args[16], $args[17], $args[15], $args[15], $args[15], $args[18], $args[19], $args[19], $args[20], $args[20], $args[21], $args[18], $args[22], $args[18], $args[22], $args[22], $args[26], $args[23], $args[24], $args[25]), \ARRAY_A);
    }
    /**
     * Count SQL matches before pagination.
     *
     * @param BookingListCriteria $criteria Filters.
     */
    public function count(BookingListCriteria $criteria): int
    {
        return (int) array_sum(array_column($this->counts($criteria), 'total'));
    }
    /**
     * Aggregate filtered status and issue counts without fetching guest records.
     *
     * @param BookingListCriteria $criteria Filters without encrypted text search.
     * @return array<int,array<string,mixed>>
     */
    public function counts(BookingListCriteria $criteria): array
    {
        $wpdb = $this->wpdb;
        $args = $this->bindings($criteria);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.status, COUNT(*) AS total,\n SUM(INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ',')) > 0) AS unassigned,\n SUM(INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ',')) > 0) AS on_hold,\n SUM(INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ',')) > 0) AS calendar_conflict,\n SUM(INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ',')) > 0) AS transfer_overdue FROM ( SELECT totals.*, CASE\n WHEN net_collected > GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) THEN 'refund_due'\n WHEN paid > 0 AND refunded >= paid AND (status NOT IN ('cancelled','no_show') OR GREATEST(0, fee_cents - adjustment_cents) = 0) THEN 'refunded'\n WHEN paid = 0 AND GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) = 0 THEN 'no_payment'\n WHEN paid > 0 AND net_collected >= GREATEST(0, CASE WHEN status IN ('cancelled','no_show') THEN fee_cents ELSE total_amount_cents END - adjustment_cents) THEN 'paid_in_full'\n WHEN pending_count > 0 THEN 'payment_pending'\n WHEN status NOT IN ('cancelled','no_show') AND deposit_amount_cents > 0 AND net_collected < deposit_amount_cents THEN 'deposit_due'\n WHEN status NOT IN ('cancelled','no_show') AND deposit_amount_cents > 0 AND net_collected = deposit_amount_cents AND net_collected < total_amount_cents THEN 'deposit_held'\n WHEN net_collected > 0 THEN 'partially_paid'\n ELSE 'unpaid' END AS payment_state FROM ( SELECT b.*, CASE WHEN b.status IN ('cancelled','no_show') THEN (\n SELECT COALESCE(SUM(fee.amount_cents), 0)\n FROM %i fee WHERE fee.property_id = b.property_id AND fee.booking_id = b.id AND fee.kind <> 'balance_adjustment') ELSE 0 END AS fee_cents, (\n SELECT COALESCE(SUM(adj.amount_cents), 0)\n FROM %i adj WHERE adj.property_id = b.property_id AND adj.booking_id = b.id AND adj.kind = 'balance_adjustment') AS adjustment_cents, g.first_name, g.last_name, g.email, g.pii_encrypted, t.name AS accommodation_type_name, a.accommodation_number, COALESCE(p.paid,0) AS paid, COALESCE(p.refunded,0) AS refunded, COALESCE(p.retained,0) AS retained, COALESCE(p.pending_count,0) AS pending_count, GREATEST(0, COALESCE(p.paid,0) - COALESCE(p.refunded,0)) AS net_collected FROM %i b\n LEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n LEFT JOIN %i t ON t.id = b.accommodation_type_id AND t.property_id = b.property_id\n LEFT JOIN %i a ON a.id = b.accommodation_id AND a.property_id = b.property_id LEFT JOIN ( SELECT booking_id, SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS paid, SUM(CASE WHEN kind = 'refund' AND status = 'succeeded' THEN amount_cents ELSE 0 END) AS refunded, SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN retained_amount_cents ELSE 0 END) AS retained, SUM(CASE WHEN kind = 'payment' AND status = 'pending' AND method NOT IN ('cash','external_terminal','bank_transfer') THEN 1 ELSE 0 END) AS pending_count FROM %i WHERE property_id = %d AND deleted_at IS NULL GROUP BY booking_id ) p ON p.booking_id = b.id\n WHERE b.property_id = %d AND b.deleted_at IS NULL ) totals) b\nWHERE (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.status, ',')))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.accommodation_type_id, ',')))\nAND (%d = 0 OR b.guest_id = %d)\nAND (%s = '' OR (%s = 'stay' AND b.check_out > NULLIF(%s, '')) OR (%s != 'stay' AND b.%i >= NULLIF(%s, '')))\nAND (%s = '' OR (%s = 'stay' AND b.check_in <= NULLIF(%s, '')) OR (%s = 'created_at' AND b.created_at < NULLIF(%s, '')) OR (%s NOT IN ('stay','created_at') AND b.%i <= NULLIF(%s, '')))\nAND (%s = '' OR b.booking_number LIKE %s OR b.pii_encrypted = 1 OR CONCAT_WS(' ', b.first_name, b.last_name) LIKE %s OR b.email LIKE %s)\nAND (%s = 'all' OR (%s = 'upcoming' AND b.status IN ('pending','tentative','confirmed') AND b.check_in >= %s AND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > %s)) OR (%s = 'in_house' AND b.status = 'checked_in') OR (%s = 'past' AND b.status IN ('checked_out','no_show')) OR (%s = 'needs_action' AND INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ','))))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.payment_state, ',')))\nAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.source, ',')))\nAND (%d = 0 OR INSTR(CONCAT(',', %s, ','), CONCAT(',', b.id, ','))) GROUP BY b.status", $this->issue_ids($criteria, 'unassigned'), $this->issue_ids($criteria, 'on_hold'), $this->issue_ids($criteria, 'calendar_conflict'), $this->issue_ids($criteria, 'transfer_overdue'), $wpdb->prefix . 'amst_booking_obligations', $wpdb->prefix . 'amst_booking_obligations', $args[0], $args[1], $args[2], $args[3], $args[4], $args[5], $args[5], $args[6], $args[6], $args[7], $args[7], $args[8], $args[8], $args[11], $args[9], $args[11], $args[9], $args[10], $args[11], $args[12], $args[9], $args[12], $args[9], $args[12], $args[9], $args[10], $args[12], $args[13], $args[14], $args[14], $args[14], $args[15], $args[15], $args[16], $args[17], $args[15], $args[15], $args[15], $args[18], $args[19], $args[19], $args[20], $args[20], $args[21], $args[18]), \ARRAY_A);
        $this->assert_query();
        return $rows ?? array();
    }
    /**
     * Count all tabs in one property-scoped query, independent of active filters.
     *
     * @param BookingListCriteria $criteria Property and clock snapshot.
     * @return array<string,int>
     */
    public function view_counts(BookingListCriteria $criteria): array
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) AS `all`,\n SUM(status IN ('pending','tentative','confirmed') AND check_in >= %s\n AND (status != 'tentative' OR hold_expires_at IS NULL OR hold_expires_at > %s)) AS upcoming,\n SUM(status = 'checked_in') AS in_house,\n SUM(status IN ('checked_out','no_show')) AS past,\n SUM(INSTR(CONCAT(',', %s, ','), CONCAT(',', id, ',')) > 0) AS needs_action\n FROM %i WHERE property_id = %d AND deleted_at IS NULL", $criteria->today(), $criteria->now()->format('Y-m-d H:i:s'), implode(',', array_column($criteria->attention, 'id')), $wpdb->prefix . 'amst_bookings', $criteria->property_id), \ARRAY_A);
        $this->assert_query();
        return array_map('intval', $row);
    }
    /**
     * Reuse frozen attention membership for each aggregate.
     *
     * @param BookingListCriteria $criteria Snapshot.
     * @param string              $issue Issue name.
     */
    private function issue_ids(BookingListCriteria $criteria, string $issue): string
    {
        $matches = array_filter($criteria->attention, static fn(array $item): bool => in_array($issue, $item['issues'], \true));
        return implode(',', array_column($matches, 'id'));
    }
    /**
     * Bind identical predicates for pages and counts.
     *
     * @param BookingListCriteria $criteria Filters.
     * @return array<int,int|string>
     */
    private function bindings(BookingListCriteria $criteria): array
    {
        $dates = $criteria->dates();
        $column = in_array($dates['kind'], array('check_in', 'check_out', 'created_at'), \true) ? $dates['kind'] : 'check_in';
        return array($this->wpdb->prefix . 'amst_bookings', $this->wpdb->prefix . 'amst_guests', $this->wpdb->prefix . 'amst_accommodation_types', $this->wpdb->prefix . 'amst_accommodations', $this->wpdb->prefix . 'amst_payments', $criteria->property_id, implode(',', $criteria->values('statuses')), implode(',', $criteria->values('accommodation_type_ids')), (int) ($criteria->filters['guest_id'] ?? 0), $dates['kind'], $column, $dates['from'], $dates['to'], $criteria->search(), '%' . $this->wpdb->esc_like($criteria->search()) . '%', $criteria->view(), $criteria->today(), $criteria->now()->format('Y-m-d H:i:s'), implode(',', $criteria->attention_ids()), implode(',', $criteria->values('payment_state')), implode(',', $criteria->values('source')), (int) (array() !== $criteria->values('issue')));
    }
    /**
     * Never treat a failed query as an empty list.
     *
     * @throws RuntimeException On database failure.
     */
    private function assert_query(): void
    {
        if ('' !== (string) $this->wpdb->last_error) {
            throw new RuntimeException(esc_html__('Bookings could not be loaded.', 'amelia-stay'));
        }
    }
}
