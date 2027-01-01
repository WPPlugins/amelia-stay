<?php

/**
 * WPDB implementation of PaymentRepositoryInterface.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentSettlement;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\PaymentType;
use AmeliaStay\Domain\Payment\ValueObject\PaymentVoid;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
/**
 * Persists Payment entities to amst_payments via $wpdb.
 */
final class WpdbPaymentRepository implements PaymentRepositoryInterface
{
    /**
     * Registered gateway contributions.
     *
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    private const TABLE = 'amst_payments';
    /**
     * WordPress database abstraction.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully-qualified table name.
     *
     * @var string
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object                      $wpdb WordPress $wpdb instance.
     * @param PaymentGatewayRegistry|null $gateways Registered lookup semantics.
     */
    public function __construct(object $wpdb, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->gateways = $gateways ?? ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
        $this->wpdb = $wpdb;
        $this->table = $wpdb->prefix . self::TABLE;
    }
    /**
     * Insert or update a payment record.
     *
     * Sets payment->id on insert. Updates updated_at on every call.
     *
     * @param Payment $payment Entity to persist (id=null for insert).
     *
     * @throws RuntimeException When the database operation fails.
     */
    public function save(Payment $payment): void
    {
        if ($payment->property_id <= 0) {
            throw new RuntimeException('Cannot persist a Payment without a valid property_id.');
        }
        $wpdb = $this->wpdb;
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $data = array('booking_id' => $payment->booking_id, 'property_id' => $payment->property_id, 'kind' => $payment->kind->value, 'parent_payment_id' => $payment->parent_payment_id, 'gateway' => $payment->gateway, 'method' => $payment->method->value, 'gateway_transaction_id' => $payment->gateway_transaction_id, 'idempotency_key' => $payment->idempotency_key, 'gateway_charge_id' => $payment->gateway_charge_id, 'reference' => $payment->entry->reference, 'gateway_refund_id' => $payment->gateway_refund_id, 'status' => $payment->status->value, 'type' => $payment->type->value, 'amount_cents' => $payment->amount_cents, 'retained_amount_cents' => $payment->settlement->retained_amount_cents, 'settlement_reason' => $payment->settlement->reason, 'currency' => $payment->currency, 'recorded_by' => $payment->recorded_by, 'note' => $payment->entry->note, 'received_at' => self::utc_or_null($payment->entry->received_at), 'transaction_at' => self::utc_or_null($payment->entry->received_at ?? (null !== $payment->id ? $payment->created_at : $now)), 'voided_at' => self::utc_or_null(($nullsafeVariable1 = $payment->void) ? $nullsafeVariable1->at : null), 'voided_by' => ($nullsafeVariable2 = $payment->void) ? $nullsafeVariable2->by : null, 'void_reason' => ($nullsafeVariable3 = $payment->void) ? $nullsafeVariable3->reason : null, 'due_date' => $payment->entry->due_date, 'updated_at' => $now->format('Y-m-d H:i:s'));
        $formats = array('%d', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s');
        if (null === $payment->id) {
            $data['created_at'] = $now->format('Y-m-d H:i:s');
            $formats[] = '%s';
            $result = $wpdb->insert($this->table, $data, $formats);
            if (\false === $result) {
                throw new RuntimeException('Failed to insert payment record: ' . \esc_html((string) $wpdb->last_error));
            }
            $payment->id = (int) $wpdb->insert_id;
            $payment->created_at = $now;
        } else {
            $result = $wpdb->update($this->table, $data, array('id' => $payment->id), $formats, array('%d'));
            if (\false === $result) {
                throw new RuntimeException('Failed to update payment record: ' . \esc_html((string) $wpdb->last_error));
            }
        }
        $payment->updated_at = $now;
        \do_action('ameliastay_booking_payment_changed', $payment->property_id, $payment->booking_id);
    }
    /**
     * Find a payment by id.
     *
     * @param int $payment_id Payment primary key.
     */
    public function find_by_id(int $payment_id): ?Payment
    {
        $wpdb = $this->wpdb;
        $table = $this->table;
        $row = $wpdb->get_row($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE id = %d AND deleted_at IS NULL LIMIT 1", $table, $table, $table, $payment_id), \ARRAY_A);
        return null !== $row ? $this->hydrate((array) $row) : null;
    }
    /**
     * Find a payment by its booking foreign key.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  FK to amst_bookings.
     *
     * @return Payment|null Null when no matching row exists.
     */
    public function find_by_booking_id(int $property_id, int $booking_id): ?Payment
    {
        $wpdb = $this->wpdb;
        $table = $this->table;
        $row = $wpdb->get_row($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE property_id = %d AND booking_id = %d AND kind = 'payment' AND deleted_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 1", $table, $table, $table, $property_id, $booking_id), \ARRAY_A);
        return null !== $row ? $this->hydrate((array) $row) : null;
    }
    /**
     * Find all active payments for a booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     *
     * @return Payment[]
     */
    public function find_all_by_booking_id(int $property_id, int $booking_id): array
    {
        $wpdb = $this->wpdb;
        $table = $this->table;
        return $this->hydrate_rows($wpdb->get_results($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE property_id = %d AND booking_id = %d AND kind = 'payment' AND deleted_at IS NULL ORDER BY created_at ASC, id ASC", $table, $table, $table, $property_id, $booking_id), \ARRAY_A));
    }
    /**
     * Find refundable payments for a booking, newest first.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     *
     * @return Payment[]
     */
    public function find_refundable_by_booking_id(int $property_id, int $booking_id): array
    {
        $wpdb = $this->wpdb;
        $table = $this->table;
        return $this->hydrate_rows($wpdb->get_results($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE property_id = %d AND booking_id = %d AND kind = %s AND deleted_at IS NULL AND status = %s AND method IN (%s, %s, %s) HAVING ledger_refunded_cents + ledger_pending_refund_cents < amount_cents ORDER BY created_at DESC, id DESC", $table, $table, $table, $property_id, $booking_id, PaymentKind::Payment()->value, PaymentStatus::Succeeded()->value, PaymentMethod::Card()->value, PaymentMethod::PayPal()->value, PaymentMethod::WooCommerce()->value), \ARRAY_A));
    }
    /**
     * Summarize active payment rows for a booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     * @throws RuntimeException When payment totals cannot be read.
     */
    public function summarize_for_booking(int $property_id, int $booking_id): BookingPaymentSummary
    {
        $wpdb = $this->wpdb;
        $table = $this->table;
        $row = $wpdb->get_row($wpdb->prepare("SELECT SUM(CASE WHEN kind = 'payment' AND status <> 'voided' THEN 1 ELSE 0 END) AS payment_count,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN amount_cents ELSE 0 END), 0) AS paid_amount_cents,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'refund' AND status = 'succeeded' THEN amount_cents ELSE 0 END), 0) AS refunded_amount_cents,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN retained_amount_cents ELSE 0 END), 0) AS retained_amount_cents,\n\t\t\t\t\tSUM(CASE WHEN kind = 'payment' AND status = 'pending' THEN 1 ELSE 0 END) AS pending_count,\n\t\t\t\t\tSUM(CASE WHEN kind = 'payment' AND status = 'pending' AND method NOT IN ('cash','external_terminal','bank_transfer') THEN 1 ELSE 0 END) AS online_pending_count,\n\t\t\t\t\tSUM(CASE WHEN kind = 'payment' AND status = 'failed' THEN 1 ELSE 0 END) AS failed_count\n\t\t\t\tFROM %i\n\t\t\t\tWHERE property_id = %d AND booking_id = %d AND deleted_at IS NULL", $table, $property_id, $booking_id), \ARRAY_A);
        if ('' !== (string) $wpdb->last_error) {
            throw new RuntimeException('Booking payments could not be loaded.');
        }
        if (!\is_array($row)) {
            return new BookingPaymentSummary($booking_id, 0, 0, 0, PaymentStatus::Pending(), 0);
        }
        return new BookingPaymentSummary($booking_id, (int) $row['paid_amount_cents'], (int) $row['refunded_amount_cents'], (int) $row['retained_amount_cents'], \AmeliaStay\Infrastructure\Persistence\Payment\PaymentSummaryStatus::from_row($row), (int) $row['payment_count'], (int) ($row['online_pending_count'] ?? 0));
    }
    /**
     * Find a ledger record by its own key: a refund key or a manual submission.
     *
     * @param string $idempotency_key Ledger key.
     *
     * @return Payment|null Null when no matching row exists.
     */
    public function find_by_idempotency_key(string $idempotency_key): ?Payment
    {
        $wpdb = $this->wpdb;
        $table = $this->table;
        $row = $wpdb->get_row($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE idempotency_key = %s AND deleted_at IS NULL LIMIT 1", $table, $table, $table, $idempotency_key), \ARRAY_A);
        return null !== $row ? $this->hydrate((array) $row) : null;
    }
    /**
     * Find a payment by gateway transaction ID.
     *
     * @param string $gateway_transaction_id Gateway transaction ID.
     * @param string $gateway                Gateway key.
     *
     * @return Payment|null Null when no matching row exists.
     */
    public function find_by_gateway_transaction_id(string $gateway_transaction_id, string $gateway): ?Payment
    {
        $wpdb = $this->wpdb;
        $table = $this->table;
        if (($nullsafeVariable4 = $this->gateways->get($gateway)) ? $nullsafeVariable4->metadata->lookup_transaction_only : null) {
            $row = $wpdb->get_row($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE gateway_transaction_id = %s AND deleted_at IS NULL LIMIT 1", $table, $table, $table, $gateway_transaction_id), \ARRAY_A);
        } else {
            $row = $wpdb->get_row($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE ( gateway_charge_id = %s OR gateway_transaction_id = %s ) AND kind = 'payment' AND deleted_at IS NULL LIMIT 1", $table, $table, $table, $gateway_transaction_id, $gateway_transaction_id), \ARRAY_A);
        }
        return null !== $row ? $this->hydrate((array) $row) : null;
    }
    /**
     * Find pending ledger records of one kind created before a given timestamp.
     *
     * @param DateTimeImmutable $threshold Upper bound on created_at (exclusive).
     * @param PaymentKind|null  $kind      Payments when null (default), or the given kind.
     *
     * @return Payment[] Matching payment entities.
     *
     * @throws RuntimeException When the pending batch cannot be read.
     */
    public function find_pending_older_than(DateTimeImmutable $threshold, ?PaymentKind $kind = null): array
    {
        $kind = $kind ?? PaymentKind::Payment();
        $wpdb = $this->wpdb;
        $table = $this->table;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT p.*, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'succeeded' AND r.deleted_at IS NULL), 0) AS ledger_refunded_cents, COALESCE((SELECT SUM(r.amount_cents) FROM %i r WHERE r.parent_payment_id = p.id AND r.kind = 'refund' AND r.status = 'pending' AND r.deleted_at IS NULL), 0) AS ledger_pending_refund_cents FROM %i p WHERE kind = %s AND status = 'pending' AND created_at < %s AND deleted_at IS NULL", $table, $table, $table, $kind->value, $threshold->format('Y-m-d H:i:s')), \ARRAY_A);
        if (!\is_array($rows) || '' !== (string) $wpdb->last_error) {
            throw new RuntimeException(\esc_html(\sprintf('Failed to load pending %s records.', $kind->value)));
        }
        return \array_map(fn($row) => $this->hydrate((array) $row), $rows);
    }
    /**
     * Number of failed refunds recorded for a payment.
     *
     * @param int $payment_id Refunded payment.
     */
    public function get_failed_refund_count(int $payment_id): int
    {
        $wpdb = $this->wpdb;
        return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i WHERE parent_payment_id = %d AND kind = 'refund' AND status = 'failed' AND deleted_at IS NULL", $this->table, $payment_id));
    }
    /**
     * Hydrate payment rows.
     *
     * @param mixed $rows Raw rows.
     *
     * @return Payment[]
     */
    private function hydrate_rows($rows): array
    {
        if (!\is_array($rows)) {
            return array();
        }
        return \array_map(fn($row) => $this->hydrate((array) $row), $rows);
    }
    /**
     * Hydrate a DB row array into a Payment entity.
     *
     * @param array<string,mixed> $row Raw DB row.
     *
     * @return Payment Hydrated entity.
     */
    private function hydrate(array $row): Payment
    {
        $utc = new DateTimeZone('UTC');
        $gateway = isset($row['gateway']) && '' !== (string) $row['gateway'] ? (string) $row['gateway'] : 'stripe';
        $payment = new Payment((int) $row['booking_id'], isset($row['gateway_transaction_id']) ? (string) $row['gateway_transaction_id'] : null, isset($row['gateway_refund_id']) ? (string) $row['gateway_refund_id'] : null, PaymentStatus::from((string) $row['status']), PaymentType::from((string) $row['type']), (int) $row['amount_cents'], (string) $row['currency'], new DateTimeImmutable((string) $row['created_at'], $utc), new DateTimeImmutable((string) $row['updated_at'], $utc));
        $payment->id = (int) $row['id'];
        $payment->property_id = (int) $row['property_id'];
        $payment->gateway = $gateway;
        $payment->gateway_charge_id = isset($row['gateway_charge_id']) ? (string) $row['gateway_charge_id'] : null;
        $payment->refunded_amount_cents = (int) ($row['ledger_refunded_cents'] ?? 0);
        $payment->pending_refund_cents = (int) ($row['ledger_pending_refund_cents'] ?? 0);
        $payment->settlement = new PaymentSettlement((int) ($row['retained_amount_cents'] ?? 0), (string) ($row['settlement_reason'] ?? 'none'));
        $payment->deleted_at = self::utc_date($row, 'deleted_at');
        $this->hydrate_ledger_fields($payment, $row);
        return $payment;
    }
    /**
     * Hydrate ledger columns added in migrations 038 and 043.
     *
     * @param Payment             $payment Entity being hydrated.
     * @param array<string,mixed> $row     Raw DB row.
     */
    private function hydrate_ledger_fields(Payment $payment, array $row): void
    {
        $payment->kind = PaymentKind::tryFrom((string) ($row['kind'] ?? '')) ?? PaymentKind::Payment();
        $payment->parent_payment_id = isset($row['parent_payment_id']) ? (int) $row['parent_payment_id'] : null;
        $payment->method = PaymentMethod::tryFrom((string) ($row['method'] ?? '')) ?? PaymentMethod::from_gateway($payment->gateway);
        $payment->idempotency_key = isset($row['idempotency_key']) ? (string) $row['idempotency_key'] : null;
        $payment->recorded_by = isset($row['recorded_by']) ? (int) $row['recorded_by'] : null;
        $payment->entry = new ManualEntry(isset($row['reference']) ? (string) $row['reference'] : null, isset($row['note']) ? (string) $row['note'] : null, self::utc_date($row, 'received_at'), isset($row['due_date']) && '' !== (string) $row['due_date'] ? (string) $row['due_date'] : null);
        $voided_at = self::utc_date($row, 'voided_at');
        $payment->void = null !== $voided_at ? new PaymentVoid($voided_at, (int) ($row['voided_by'] ?? 0), (string) ($row['void_reason'] ?? '')) : null;
    }
    /**
     * Read an optional UTC datetime column.
     *
     * @param array<string,mixed> $row    Raw DB row.
     * @param string              $column Column name.
     */
    private static function utc_date(array $row, string $column): ?DateTimeImmutable
    {
        return isset($row[$column]) && '' !== (string) $row[$column] ? new DateTimeImmutable((string) $row[$column], new DateTimeZone('UTC')) : null;
    }
    /**
     * Format an optional datetime for a UTC column.
     *
     * @param DateTimeImmutable|null $value Datetime.
     */
    private static function utc_or_null(?DateTimeImmutable $value): ?string
    {
        return null !== $value ? $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s') : null;
    }
}
