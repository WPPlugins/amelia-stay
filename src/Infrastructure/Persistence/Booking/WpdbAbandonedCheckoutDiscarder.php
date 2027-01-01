<?php

/**
 * Soft-deletes the booking of an abandoned online checkout.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\AbandonedCheckoutDiscarderInterface;
use AmeliaStay\Infrastructure\Persistence\WpdbLocalTransaction;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Only while the booking is still pending and has no captured payment (moved from
 * PendingBookingPaymentCleanupTask, AMST-400 R13).
 */
final class WpdbAbandonedCheckoutDiscarder implements AbandonedCheckoutDiscarderInterface
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Constructor.
     *
     * @param object          $wpdb   WordPress $wpdb instance.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(object $wpdb, LoggerInterface $logger)
    {
        $this->wpdb = $wpdb;
        $this->logger = $logger;
    }
    /**
     * Soft-delete an abandoned checkout: only while the booking is still pending and has no
     * captured payment.
     *
     * Runs under the booking row lock that BookingPaymentService takes to record a capture, so
     * a capture that commits first (matched, mismatched or unverified) keeps the booking, and
     * one that commits after it restores the booking as cancelled. Any database error (the
     * transaction, the lock, the capture check, the update or the commit) keeps the booking.
     *
     * Inside a transaction the caller opened through WpdbTransactionManager, the work joins it:
     * no START TRANSACTION (which would commit the caller's work), and no COMMIT or ROLLBACK,
     * which stay the caller's (WpdbLocalTransaction).
     *
     * @param int $booking_id Booking primary key.
     *
     * @return bool True when the deletion was committed, or written into the caller's transaction.
     */
    public function discard(int $booking_id): bool
    {
        $transaction = new WpdbLocalTransaction($this->wpdb);
        if (!$this->lock_booking($transaction, $booking_id)) {
            return $this->abandon_soft_delete($transaction, $booking_id);
        }
        $captured = $this->has_captured_payment($booking_id);
        if (null === $captured) {
            return $this->abandon_soft_delete($transaction, $booking_id);
        }
        if ($captured) {
            $transaction->rollback();
            $this->logger->info('Abandoned checkout discard: booking has a captured payment, not soft-deleted.', array('booking_id' => $booking_id));
            return \false;
        }
        $result = $this->discard_pending_booking($booking_id);
        if (\false === $result || !$transaction->commit()) {
            return $this->abandon_soft_delete($transaction, $booking_id);
        }
        if (0 === $result) {
            $this->logger->warning('Abandoned checkout discard: booking no longer pending, not soft-deleted.', array('booking_id' => $booking_id));
            return \false;
        }
        return \true;
    }
    /**
     * Open a transaction (or join the caller's) and take the booking row lock.
     *
     * @param WpdbLocalTransaction $transaction Transaction of this discard.
     * @param int                  $booking_id  Booking primary key.
     * @return bool False when either statement failed.
     */
    private function lock_booking(WpdbLocalTransaction $transaction, int $booking_id): bool
    {
        $wpdb = $this->wpdb;
        return $transaction->begin() && \false !== $wpdb->query($wpdb->prepare('SELECT id FROM %i WHERE id = %d FOR UPDATE', $wpdb->prefix . 'amst_bookings', $booking_id));
    }
    /**
     * Roll back (the caller's transaction is the caller's to end) and keep the booking after a database error.
     *
     * @param WpdbLocalTransaction $transaction Transaction of this discard.
     * @param int                  $booking_id  Booking primary key.
     */
    private function abandon_soft_delete(WpdbLocalTransaction $transaction, int $booking_id): bool
    {
        $error = $this->wpdb->last_error;
        $transaction->rollback();
        $this->logger->error('Abandoned checkout discard: DB error soft-deleting booking.', array('booking_id' => $booking_id, 'db_error' => $error));
        return \false;
    }
    /**
     * Whether the gateway already took money for the booking (any verified or unverified capture).
     *
     * A locking read, taken under the booking row lock: it sees every capture committed before that lock was granted,
     * also when the discard joined a caller's transaction, whose consistent-read snapshot (REPEATABLE READ) may be
     * older than the lock. The capture path takes the booking lock first, so the lock order is the same.
     *
     * @param int $booking_id Booking primary key.
     * @return bool|null Null when the check itself failed.
     */
    private function has_captured_payment(int $booking_id): ?bool
    {
        $wpdb = $this->wpdb;
        $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i WHERE booking_id = %d AND kind = 'payment' AND status IN ('succeeded', 'partially_refunded', 'refunded') AND deleted_at IS NULL FOR UPDATE", $wpdb->prefix . 'amst_payments', $booking_id));
        // COUNT(*) always returns a row: null means the query failed.
        if (null === $count) {
            return null;
        }
        return (int) $count > 0;
    }
    /**
     * Set deleted_at on the booking while it is still pending.
     *
     * @param int $booking_id Booking primary key.
     * @return int|false Rows updated, or false on a database error.
     */
    private function discard_pending_booking(int $booking_id)
    {
        $wpdb = $this->wpdb;
        $now = \current_time('mysql', \true);
        return $wpdb->update(
            $wpdb->prefix . 'amst_bookings',
            array('deleted_at' => $now, 'updated_at' => $now),
            // Still pending only: a capture that confirmed the booking meanwhile keeps it.
            array('id' => $booking_id, 'status' => 'pending'),
            array('%s', '%s'),
            array('%d', '%s')
        );
    }
}
