<?php

/**
 * Core expiry of an online checkout whose gateway is no longer registered.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\BookingPaymentService;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentFailureReason;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbAbandonedCheckoutDiscarder;
use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
use DateTimeImmutable;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/** Uses the existing failure/discard and late-capture paths; never calls a removed gateway. */
final class UnregisteredPaymentExpiry
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var BookingPaymentService
     */
    private BookingPaymentService $payments;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $ledger;
    /**
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    /**
     * Constructor.
     *
     * @param object                     $wpdb Database connection.
     * @param BookingPaymentService      $payments Existing failure and late-capture state machine.
     * @param LoggerInterface            $logger Diagnostic logger.
     * @param PaymentRepositoryInterface $ledger Current payment state after the booking lock.
     * @param PaymentGatewayRegistry     $gateways Registered gateways that still own pending payments.
     */
    public function __construct(object $wpdb, BookingPaymentService $payments, LoggerInterface $logger, PaymentRepositoryInterface $ledger, PaymentGatewayRegistry $gateways)
    {
        $this->wpdb = $wpdb;
        $this->payments = $payments;
        $this->logger = $logger;
        $this->ledger = $ledger;
        $this->gateways = $gateways;
    }
    /**
     * Expire only after the actual payment hold ends, serialized with capture and discard.
     *
     * The failure and discard join this transaction. A capture that won the booking lock is
     * preserved by both existing paths; a later capture restores the discarded booking as
     * cancelled and sends the existing staff notice. Removing an expired hold cannot increase
     * availability twice: inventory already stops counting it at its expiry.
     *
     * The payment this run fails keeps the reason `gateway_unavailable`. When its booking is
     * discarded as well, `ameliastay_payment_gateway_unavailable` tells staff that the guest
     * may have been charged; a booking that stays (paid, closed, or still waiting for another
     * registered gateway) keeps only the reason.
     *
     * @param Payment           $payment Candidate pending online payment.
     * @param DateTimeImmutable $now Current UTC instant.
     * @param DateTimeImmutable $legacy_threshold Legacy fallback for payments without a stored hold.
     * @throws \RuntimeException When the booking lock cannot be taken.
     * @throws Throwable When persistence fails; nothing is expired partially.
     */
    public function expire(Payment $payment, DateTimeImmutable $now, DateTimeImmutable $legacy_threshold): void
    {
        $wpdb = $this->wpdb;
        $transactions = new WpdbTransactionManager($wpdb);
        $transactions->begin();
        try {
            $booking = $wpdb->get_row($wpdb->prepare('SELECT status, deleted_at FROM %i WHERE id = %d AND property_id = %d FOR UPDATE', $wpdb->prefix . 'amst_bookings', $payment->booking_id, $payment->property_id), \ARRAY_A);
            if ('' !== (string) $wpdb->last_error) {
                throw new \RuntimeException('Could not lock an unregistered-gateway checkout for expiry.');
            }
            $current = $this->ledger->find_by_id((int) $payment->id);
            if (null === $current || PaymentStatus::Pending() !== $current->status || !$this->hold_has_expired($current, $now, $legacy_threshold)) {
                $transactions->commit();
                return;
            }
            if ($this->fail_and_release($payment, $booking, $now)) {
                $transactions->commit();
            } else {
                $transactions->rollback();
            }
        } catch (Throwable $error) {
            $transactions->rollback();
            throw $error;
        }
    }
    /**
     * Fail the payment, then discard its booking and release its expired holds when no
     * registered gateway still owns them. Runs inside expire()'s transaction.
     *
     * @param Payment                  $payment Expiring payment, pending under the booking lock.
     * @param array<string,mixed>|null $booking Locked booking row.
     * @param DateTimeImmutable        $now Expiry cutoff.
     * @return bool False when the discard failed and everything must be rolled back.
     * @throws \RuntimeException When a read or write fails.
     */
    private function fail_and_release(Payment $payment, ?array $booking, DateTimeImmutable $now): bool
    {
        $this->payments->on_payment_failed_for_payment((int) $payment->id);
        $failed = $this->record_unavailable_gateway($payment);
        if ($this->has_registered_pending_payment($payment)) {
            return \true;
        }
        $discard = $this->needs_discard($payment, $booking);
        if ($discard && !(new WpdbAbandonedCheckoutDiscarder($this->wpdb, $this->logger))->discard($payment->booking_id)) {
            return \false;
        }
        $this->release_expired_holds($payment, $now);
        if (null !== $failed && $discard) {
            // Queued inside this transaction: a rollback leaves neither the failure nor the email.
            \do_action('ameliastay_payment_gateway_unavailable', $failed);
        }
        return \true;
    }
    /**
     * Store why the payment failed when this run moved it from pending to failed.
     *
     * The existing failure path does nothing for a row a capture settled meanwhile, so the
     * row is read again under the booking lock: only this transition is marked, once.
     *
     * @param Payment $payment Expiring payment.
     * @return Payment|null The failed payment, or null when this run did not fail it.
     * @throws \RuntimeException When the reason cannot be stored.
     */
    private function record_unavailable_gateway(Payment $payment): ?Payment
    {
        $failed = $this->ledger->find_by_id((int) $payment->id);
        if (null === $failed || PaymentStatus::Failed() !== $failed->status) {
            return null;
        }
        $wpdb = $this->wpdb;
        if (\false === $wpdb->update($wpdb->prefix . 'amst_payments', array('note' => PaymentFailureReason::GATEWAY_UNAVAILABLE), array('id' => (int) $payment->id, 'status' => PaymentStatus::Failed()->value), array('%s'), array('%d', '%s'))) {
            throw new \RuntimeException('Could not store why the payment failed.');
        }
        return $failed;
    }
    /**
     * Another online payment still belongs to a registered gateway's reconciliation policy.
     *
     * Its booking and hold rows remain that policy's responsibility, even after this older
     * absent-gateway payment failed. All readers run under the same booking row lock.
     *
     * @param Payment $expired Expired payment.
     * @throws \RuntimeException When the sibling-payment read fails.
     */
    private function has_registered_pending_payment(Payment $expired): bool
    {
        $payments = $this->ledger->find_all_by_booking_id($expired->property_id, $expired->booking_id);
        if ('' !== (string) $this->wpdb->last_error) {
            throw new \RuntimeException('Could not check other pending payments before expiry.');
        }
        foreach ($payments as $payment) {
            if ($payment->id !== $expired->id && PaymentStatus::Pending() === $payment->status && !$payment->method->is_manual() && $this->gateways->has($payment->gateway)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Paid or already closed bookings keep their state when another pending payment expires.
     *
     * @param Payment                  $payment Expiring payment.
     * @param array<string,mixed>|null $booking Locked booking row.
     * @throws \RuntimeException When the captured-payment check fails.
     */
    private function needs_discard(Payment $payment, ?array $booking): bool
    {
        if (null === $booking || 'pending' !== $booking['status'] || null !== $booking['deleted_at']) {
            return \false;
        }
        $wpdb = $this->wpdb;
        $captured = $wpdb->get_col($wpdb->prepare("SELECT id FROM %i WHERE booking_id = %d AND property_id = %d AND kind = 'payment' AND status IN ('succeeded', 'partially_refunded', 'refunded') AND deleted_at IS NULL FOR UPDATE", $wpdb->prefix . 'amst_payments', $payment->booking_id, $payment->property_id));
        if ('' !== (string) $wpdb->last_error) {
            throw new \RuntimeException('Could not check captured payments before expiry.');
        }
        return array() === $captured;
    }
    /**
     * Use the stored hold, or the existing two-hour fallback when no hold row is available.
     *
     * A missing row can belong to a legacy checkout or to the expired-lock sweep. Waiting the
     * old maximum in that case never expires a checkout still opening its payment hold.
     *
     * @param Payment           $payment Current ledger row.
     * @param DateTimeImmutable $now Current UTC instant.
     * @param DateTimeImmutable $legacy_threshold Conservative deadline when no hold exists.
     * @throws \RuntimeException When the hold lookup fails.
     */
    private function hold_has_expired(Payment $payment, DateTimeImmutable $now, DateTimeImmutable $legacy_threshold): bool
    {
        $wpdb = $this->wpdb;
        $expiry = $wpdb->get_var($wpdb->prepare('SELECT MAX(expires_at) FROM %i WHERE booking_id = %d AND property_id = %d', $wpdb->prefix . 'amst_booking_locks', $payment->booking_id, $payment->property_id));
        if ('' !== (string) $wpdb->last_error) {
            throw new \RuntimeException('Could not read the payment hold for expiry.');
        }
        return null === $expiry ? $payment->created_at < $legacy_threshold : new DateTimeImmutable((string) $expiry, new DateTimeZone('UTC')) <= $now;
    }
    /**
     * Remove only this booking's expired holds, preserving unrelated sessions and properties.
     *
     * @param Payment           $payment Expired checkout.
     * @param DateTimeImmutable $now Expiry cutoff.
     * @throws \RuntimeException When hold removal fails.
     */
    private function release_expired_holds(Payment $payment, DateTimeImmutable $now): void
    {
        $wpdb = $this->wpdb;
        if (\false === $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE booking_id = %d AND property_id = %d AND expires_at <= %s', $wpdb->prefix . 'amst_booking_locks', $payment->booking_id, $payment->property_id, $now->format('Y-m-d H:i:s')))) {
            throw new \RuntimeException('Could not release the expired payment hold.');
        }
    }
}
