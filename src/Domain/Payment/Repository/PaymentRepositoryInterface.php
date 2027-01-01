<?php

/**
 * Payment repository contract.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use DateTimeImmutable;
/**
 * Persistence operations for Payment entities.
 */
interface PaymentRepositoryInterface
{
    /**
     * Persist a new or updated Payment record.
     *
     * @param Payment $payment Entity to save.
     */
    public function save(Payment $payment): void;
    /**
     * Find a payment by id.
     *
     * @param int $payment_id Payment primary key.
     *
     * @return Payment|null Null when no payment exists.
     */
    public function find_by_id(int $payment_id): ?Payment;
    /**
     * Find the payment record for a given booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     *
     * @return Payment|null Null when no payment exists yet.
     */
    public function find_by_booking_id(int $property_id, int $booking_id): ?Payment;
    /**
     * Find all active payment records for a booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     *
     * @return Payment[]
     */
    public function find_all_by_booking_id(int $property_id, int $booking_id): array;
    /**
     * Find refundable payments for a booking, newest first.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     *
     * @return Payment[]
     */
    public function find_refundable_by_booking_id(int $property_id, int $booking_id): array;
    /**
     * Summarize payment totals for a booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     *
     * @return BookingPaymentSummary
     */
    public function summarize_for_booking(int $property_id, int $booking_id): BookingPaymentSummary;
    /**
     * Find a ledger record by its own key: a refund key or a manual submission.
     *
     * @param string $idempotency_key Ledger key.
     *
     * @return Payment|null
     */
    public function find_by_idempotency_key(string $idempotency_key): ?Payment;
    /**
     * Find a payment by gateway transaction identifier (order/intent id).
     *
     * @param string $gateway_transaction_id Gateway transaction ID.
     * @param string $gateway                Gateway key.
     *
     * @return Payment|null
     */
    public function find_by_gateway_transaction_id(string $gateway_transaction_id, string $gateway): ?Payment;
    /**
     * Return pending ledger records of one kind older than the given threshold.
     *
     * @param DateTimeImmutable $threshold UTC cutoff.
     * @param PaymentKind|null  $kind      Payments when null (default), or the given kind.
     *
     * @return Payment[]
     */
    public function find_pending_older_than(DateTimeImmutable $threshold, ?PaymentKind $kind = null): array;
    /**
     * Number of failed refunds recorded for a payment.
     *
     * @param int $payment_id Refunded payment.
     */
    public function get_failed_refund_count(int $payment_id): int;
}
