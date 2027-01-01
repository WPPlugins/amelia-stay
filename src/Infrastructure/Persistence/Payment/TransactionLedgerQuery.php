<?php

/**
 * SQL for the Finance → Transactions list and totals.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Domain\Payment\ReadModel\TransactionCriteria;
use AmeliaStay\Domain\Exception\PropertyException;
use RuntimeException;
use AmeliaStay\Infrastructure\Persistence\Property\PropertyBookingReader;
/**
 * Reads payment and refund records with booking number, guest columns and the
 * derived transaction status in one query (no N+1).
 *
 * Records of discarded bookings are left out, except a payment that could not be
 * verified because its gateway was not available (note `gateway_unavailable`, see
 * PaymentFailureReason): staff must still find it, since the guest may have been charged.
 *
 * Guest name search also matches every encrypted guest; callers verify those
 * candidates after decryption (see TransactionReader).
 */
final class TransactionLedgerQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Registered gateway contributions.
     *
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    /**
     * Valid DATETIME bound to an absent date filter.
     *
     * MySQL checks a DATETIME operand even when the OR branch around it is
     * disabled, so an empty string there fails the whole query (AMST-202).
     * The flag placeholder keeps the original input and decides the filter.
     */
    private const IGNORED_DATETIME = '1000-01-01 00:00:00';
    /**
     * Constructor.
     *
     * @param object                      $wpdb Database connection.
     * @param PaymentGatewayRegistry|null $gateways Registered URL contributors.
     */
    public function __construct(object $wpdb, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->wpdb = $wpdb;
        $this->gateways = $gateways ?? ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
    }
    /**
     * Registered gateway dashboard link for a transaction.
     *
     * @param array<string,mixed> $item List item.
     * @param int                 $property_id Property scope.
     */
    public function gateway_url(array $item, int $property_id): ?string
    {
        $callback = ($nullsafeVariable1 = $this->gateways->get((string) ($item['gateway'] ?? ''))) ? $nullsafeVariable1->metadata->transaction_url : null;
        return null === $callback ? null : $callback($item, $property_id, $this->wpdb);
    }
    /**
     * One page of records in list order.
     *
     * @param TransactionCriteria $criteria Filters.
     * @param int                 $limit    Page size.
     * @param int                 $offset   Rows to skip.
     * @return array<int,array<string,mixed>>
     * @throws RuntimeException On a failed query.
     */
    public function rows(TransactionCriteria $criteria, int $limit, int $offset): array
    {
        $wpdb = $this->wpdb;
        $direction = 'asc' === $criteria->order ? 1 : -1;
        $a = \array_merge($this->filter_args($criteria), $this->outer_args($criteria), array($criteria->order_by, $direction, $direction, $direction, $limit, $offset));
        $rows = $wpdb->get_results($wpdb->prepare("SELECT t.* FROM (\n\t\t\t\t\tSELECT p.id, p.kind, p.parent_payment_id, p.booking_id, p.gateway, p.method, p.status AS stored_status, p.type AS charge_type,\n\t\t\t\t\t\tp.amount_cents, p.currency, p.gateway_transaction_id, p.gateway_charge_id, p.reference, p.gateway_refund_id, p.recorded_by, p.note,\n\t\t\t\t\t\tp.created_at, p.received_at, p.transaction_at, p.voided_at, p.voided_by, p.void_reason, p.due_date,\n\t\t\t\t\t\tCOALESCE(r.refunded, 0) AS refunded_cents, COALESCE(r.active_refunds, 0) AS active_refunds,\n\t\t\t\t\t\tCASE WHEN p.kind = 'refund' THEN 'refund' WHEN p.type = 'deposit' THEN 'deposit' ELSE 'payment' END AS tx_type,\n\t\t\t\t\t\tCASE WHEN p.kind = 'payment' AND p.status = 'succeeded' AND COALESCE(r.refunded, 0) > 0 AND COALESCE(r.refunded, 0) >= p.amount_cents THEN 'refunded'\n\t\t\t\t\t\t\tWHEN p.kind = 'payment' AND p.status = 'succeeded' AND COALESCE(r.refunded, 0) > 0 THEN 'partially_refunded'\n\t\t\t\t\t\t\tWHEN p.status = 'succeeded' THEN 'completed' ELSE p.status END AS tx_status,\n\t\t\t\t\t\tCASE WHEN p.kind = 'refund' THEN -CAST(p.amount_cents AS SIGNED) ELSE CAST(p.amount_cents AS SIGNED) END AS signed_cents,\n\t\t\t\t\t\tb.booking_number, b.guest_id, g.first_name, g.last_name, g.email, g.pii_encrypted,\n\t\t\t\t\t\tparent.transaction_at AS parent_transaction_at, parent.amount_cents AS parent_amount_cents\n\t\t\t\t\tFROM %i p\n\t\t\t\t\tINNER JOIN %i b ON b.id = p.booking_id AND b.property_id = p.property_id AND (b.deleted_at IS NULL OR (p.status = 'failed' AND p.note = 'gateway_unavailable'))\n\t\t\t\t\tLEFT JOIN %i g ON g.id = b.guest_id\n\t\t\t\t\tLEFT JOIN %i parent ON parent.id = p.parent_payment_id AND parent.property_id = p.property_id\n\t\t\t\t\tLEFT JOIN (\n\t\t\t\t\t\tSELECT parent_payment_id, SUM(CASE WHEN status = 'succeeded' THEN amount_cents ELSE 0 END) AS refunded, SUM(CASE WHEN status <> 'failed' THEN 1 ELSE 0 END) AS active_refunds\n\t\t\t\t\t\tFROM %i WHERE property_id = %d AND kind = 'refund' AND deleted_at IS NULL GROUP BY parent_payment_id\n\t\t\t\t\t) r ON r.parent_payment_id = p.id\n\t\t\t\t\tWHERE p.property_id = %d AND p.deleted_at IS NULL\n\t\t\t\t\t\tAND (%s = '' OR p.transaction_at >= %s) AND (%s = '' OR p.transaction_at < %s)\n\t\t\t\t\t\tAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', p.method, ',')))\n\t\t\t\t\t\tAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', p.id, ','))) AND (%d = 0 OR p.parent_payment_id = %d)\n\t\t\t\t\t\tAND (%s = '' OR b.booking_number LIKE %s OR p.gateway_transaction_id LIKE %s OR COALESCE(p.gateway_charge_id, p.reference) LIKE %s OR p.gateway_refund_id LIKE %s\n\t\t\t\t\t\t\tOR g.pii_encrypted = 1 OR CONCAT_WS(' ', g.first_name, g.last_name) LIKE %s OR g.email LIKE %s)\n\t\t\t\t\t\tAND (%d = 0 OR (p.kind = 'payment' AND p.status = 'failed' AND p.note = 'gateway_unavailable' AND p.transaction_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY))\n\t\t\t\t) t\n\t\t\t\tWHERE (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', t.tx_type, ','))) AND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', t.tx_status, ',')))\n\t\t\t\tORDER BY CASE WHEN %s = 'amount' THEN t.signed_cents * %d ELSE 0 END ASC, UNIX_TIMESTAMP(t.transaction_at) * %d ASC, CAST(t.id AS SIGNED) * %d ASC\n\t\t\t\tLIMIT %d OFFSET %d", $a[0], $a[1], $a[2], $a[3], $a[4], $a[5], $a[6], $a[7], $a[8], $a[9], $a[10], $a[11], $a[12], $a[13], $a[14], $a[15], $a[16], $a[17], $a[18], $a[19], $a[20], $a[21], $a[22], $a[23], $a[24], $a[25], $a[26], $a[27], $a[28], $a[29], $a[30], $a[31], $a[32], $a[33], $a[34]), \ARRAY_A);
        $this->assert_no_error();
        return \is_array($rows) ? $rows : array();
    }
    /**
     * Row count and summary buckets for the same list filters.
     *
     * Buckets add up only records in the given currency; other currencies found
     * are listed instead, so amounts in different currencies are never summed.
     *
     * @param TransactionCriteria $criteria Filters.
     * @param string              $currency Currency the buckets are in (ISO 4217, upper case).
     * @return array{total:int,collected:int,refunded:int,pending:int,other_currencies:string[]}
     * @throws RuntimeException On a failed query.
     */
    public function aggregate(TransactionCriteria $criteria, string $currency = ''): array
    {
        $wpdb = $this->wpdb;
        $a = \array_merge(\array_fill(0, 4, \strtoupper($currency)), $this->filter_args($criteria), $this->outer_args($criteria));
        $row = $wpdb->get_row($wpdb->prepare("SELECT\n\t\t\t\t\tCOUNT(*) AS total,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN t.currency = %s AND t.kind = 'payment' AND t.tx_status IN ('completed','refunded','partially_refunded') THEN t.amount_cents ELSE 0 END), 0) AS collected,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN t.currency = %s AND t.kind = 'refund' AND t.tx_status = 'completed' THEN t.amount_cents ELSE 0 END), 0) AS refunded,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN t.currency = %s AND t.kind = 'payment' AND t.tx_status = 'pending' THEN t.amount_cents ELSE 0 END), 0) AS pending,\n\t\t\t\t\tGROUP_CONCAT(DISTINCT CASE WHEN t.currency <> %s THEN t.currency END ORDER BY t.currency) AS other_currencies\n\t\t\t\tFROM (\n\t\t\t\t\tSELECT p.kind, p.amount_cents, UPPER(p.currency) AS currency,\n\t\t\t\t\t\tCASE WHEN p.kind = 'refund' THEN 'refund' WHEN p.type = 'deposit' THEN 'deposit' ELSE 'payment' END AS tx_type,\n\t\t\t\t\t\tCASE WHEN p.kind = 'payment' AND p.status = 'succeeded' AND COALESCE(r.refunded, 0) > 0 AND COALESCE(r.refunded, 0) >= p.amount_cents THEN 'refunded'\n\t\t\t\t\t\t\tWHEN p.kind = 'payment' AND p.status = 'succeeded' AND COALESCE(r.refunded, 0) > 0 THEN 'partially_refunded'\n\t\t\t\t\t\t\tWHEN p.status = 'succeeded' THEN 'completed' ELSE p.status END AS tx_status\n\t\t\t\t\tFROM %i p\n\t\t\t\t\tINNER JOIN %i b ON b.id = p.booking_id AND b.property_id = p.property_id AND (b.deleted_at IS NULL OR (p.status = 'failed' AND p.note = 'gateway_unavailable'))\n\t\t\t\t\tLEFT JOIN %i g ON g.id = b.guest_id\n\t\t\t\t\tLEFT JOIN %i parent ON parent.id = p.parent_payment_id AND parent.property_id = p.property_id\n\t\t\t\t\tLEFT JOIN (\n\t\t\t\t\t\tSELECT parent_payment_id, SUM(CASE WHEN status = 'succeeded' THEN amount_cents ELSE 0 END) AS refunded, SUM(CASE WHEN status <> 'failed' THEN 1 ELSE 0 END) AS active_refunds\n\t\t\t\t\t\tFROM %i WHERE property_id = %d AND kind = 'refund' AND deleted_at IS NULL GROUP BY parent_payment_id\n\t\t\t\t\t) r ON r.parent_payment_id = p.id\n\t\t\t\t\tWHERE p.property_id = %d AND p.deleted_at IS NULL\n\t\t\t\t\t\tAND (%s = '' OR p.transaction_at >= %s) AND (%s = '' OR p.transaction_at < %s)\n\t\t\t\t\t\tAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', p.method, ',')))\n\t\t\t\t\t\tAND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', p.id, ','))) AND (%d = 0 OR p.parent_payment_id = %d)\n\t\t\t\t\t\tAND (%s = '' OR b.booking_number LIKE %s OR p.gateway_transaction_id LIKE %s OR COALESCE(p.gateway_charge_id, p.reference) LIKE %s OR p.gateway_refund_id LIKE %s\n\t\t\t\t\t\t\tOR g.pii_encrypted = 1 OR CONCAT_WS(' ', g.first_name, g.last_name) LIKE %s OR g.email LIKE %s)\n\t\t\t\t\t\tAND (%d = 0 OR (p.kind = 'payment' AND p.status = 'failed' AND p.note = 'gateway_unavailable' AND p.transaction_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY))\n\t\t\t\t) t\n\t\t\t\tWHERE (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', t.tx_type, ','))) AND (%s = '' OR INSTR(CONCAT(',', %s, ','), CONCAT(',', t.tx_status, ',')))", $a[0], $a[1], $a[2], $a[3], $a[4], $a[5], $a[6], $a[7], $a[8], $a[9], $a[10], $a[11], $a[12], $a[13], $a[14], $a[15], $a[16], $a[17], $a[18], $a[19], $a[20], $a[21], $a[22], $a[23], $a[24], $a[25], $a[26], $a[27], $a[28], $a[29], $a[30], $a[31], $a[32]), \ARRAY_A);
        $this->assert_no_error();
        $others = (string) ($row['other_currencies'] ?? '');
        return array('total' => (int) ($row['total'] ?? 0), 'collected' => (int) ($row['collected'] ?? 0), 'refunded' => (int) ($row['refunded'] ?? 0), 'pending' => (int) ($row['pending'] ?? 0), 'other_currencies' => '' === $others ? array() : \explode(',', $others));
    }
    /**
     * Whether the property has any non-deleted booking, regardless of status.
     *
     * The flag only decides one action button, so a failed lookup reads as "none" here
     * instead of failing the summary and, with it, the whole transaction list.
     *
     * @param int $property_id Property scope.
     */
    public function has_bookings(int $property_id): bool
    {
        try {
            return (new PropertyBookingReader($this->wpdb))->has_bookings($property_id);
        } catch (PropertyException $exception) {
            return \false;
        }
    }
    /**
     * Bindings for the inner record query, in placeholder order.
     *
     * @param TransactionCriteria $criteria Filters.
     * @return array<int,int|string>
     */
    private function filter_args(TransactionCriteria $criteria): array
    {
        $prefix = $this->wpdb->prefix;
        $from = $criteria->utc_from();
        $to = $criteria->utc_to();
        $methods = \implode(',', $criteria->methods);
        $ids = \implode(',', \array_map('intval', $criteria->ids));
        $search = \trim($criteria->search);
        $like = '%' . $this->wpdb->esc_like($search) . '%';
        return array($prefix . 'amst_payments', $prefix . 'amst_bookings', $prefix . 'amst_guests', $prefix . 'amst_payments', $prefix . 'amst_payments', $criteria->property_id, $criteria->property_id, $from, '' !== $from ? $from : self::IGNORED_DATETIME, $to, '' !== $to ? $to : self::IGNORED_DATETIME, $methods, $methods, $ids, $ids, $criteria->parent_id, $criteria->parent_id, $search, $like, $like, $like, $like, $like, $like, $criteria->unverified ? 1 : 0);
    }
    /**
     * Bindings for the type and status filters.
     *
     * @param TransactionCriteria $criteria Filters.
     * @return array<int,string>
     */
    private function outer_args(TransactionCriteria $criteria): array
    {
        $types = \implode(',', $criteria->types);
        $statuses = \implode(',', $criteria->statuses);
        return array($types, $types, $statuses, $statuses);
    }
    /**
     * Fail loudly instead of returning an empty list on a database error.
     *
     * @throws RuntimeException When the last query failed.
     */
    private function assert_no_error(): void
    {
        if ('' !== (string) $this->wpdb->last_error) {
            throw new RuntimeException('Transactions could not be loaded.');
        }
    }
}
