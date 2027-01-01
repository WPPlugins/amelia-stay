<?php

/**
 * Cleans up abandoned pending bookings whose payments have failed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler\Tasks;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\AbandonedCheckoutDiscarderInterface;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbAbandonedCheckoutDiscarder;
use AmeliaStay\Infrastructure\Payment\UnregisteredPaymentExpiry;
use AmeliaStay\Application\Payment\Service\BookingPaymentService;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use DateTimeImmutable;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Runs every 30 minutes and soft-deletes pending bookings whose payment
 * is definitely failed. Bookings with a payment younger than 2 hours are left
 * alone because the gateway may still confirm it; after that the gateway says
 * whether the payment may expire (PaymentGatewayDescriptor::cleanup()), for
 * example after it recorded a payment nobody had captured. Each registered
 * gateway then does its own work after the batch (cleanup_after()).
 * Pending bank transfers are never touched.
 */
final class PendingBookingPaymentCleanupTask extends AbstractScheduledTask
{
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payment_repo;
    /**
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    /**
     * @var BookingPaymentService
     */
    private BookingPaymentService $booking_payment;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * How many hours a pending payment is given before being considered abandoned.
     */
    private const STALE_HOURS = 2;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface $payment_repo Payment persistence.
     * @param PaymentGatewayRegistry     $gateways Registered lazy cleanup handlers.
     * @param BookingPaymentService      $booking_payment State-machine service.
     * @param LoggerInterface            $logger Logger.
     */
    public function __construct(PaymentRepositoryInterface $payment_repo, PaymentGatewayRegistry $gateways, BookingPaymentService $booking_payment, LoggerInterface $logger)
    {
        $this->payment_repo = $payment_repo;
        $this->gateways = $gateways;
        $this->booking_payment = $booking_payment;
        $this->logger = $logger;
    }
    /**
     * {@inheritDoc}
     */
    public function get_hook(): string
    {
        return 'ameliastay_task_pending_payment_cleanup';
    }
    /**
     * {@inheritDoc}
     */
    public function get_schedule(): string
    {
        return 'ameliastay_thirty_minutes';
    }
    /**
     * {@inheritDoc}
     */
    public function get_lock_ttl(): int
    {
        return 1500;
    }
    /**
     * {@inheritDoc}
     */
    public function get_label(): string
    {
        return \__('Pending payment cleanup', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    public function get_description(): string
    {
        return \__('Records late online payments, completes approved online payments and soft-deletes bookings whose online payment failed more than 2 hours ago.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    public function run(): void
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $threshold = new DateTimeImmutable(\sprintf('-%d hours', self::STALE_HOURS), new DateTimeZone('UTC'));
        $payments = $this->payment_repo->find_pending_older_than($now);
        foreach ($payments as $payment) {
            // Bank transfers and other manual payments wait for staff; they are never failed or deleted here.
            if ($payment->method->is_manual()) {
                continue;
            }
            $this->process_payment($payment, $now, $threshold);
        }
        // Removed gateways have no after-batch work: their remote order/refund reconciliation
        // waits until registration returns. Core expiry above still releases their inventory.
        foreach ($this->gateways->all() as $descriptor) {
            try {
                $descriptor->cleanup_after();
            } catch (Throwable $e) {
                $this->record_item_failure($e);
                $this->logger->warning('PendingBookingPaymentCleanupTask: gateway cleanup after the batch failed.', array('gateway' => $descriptor->id(), 'error' => $e->getMessage()));
            }
        }
    }
    /**
     * Count at most one failure per payment, even if both the write and discard throw.
     *
     * @param Payment           $payment   Pending payment.
     * @param DateTimeImmutable $now       Batch start time.
     * @param DateTimeImmutable $threshold Stale payment cutoff.
     */
    private function process_payment(Payment $payment, DateTimeImmutable $now, DateTimeImmutable $threshold): void
    {
        $failure = null;
        try {
            $gateway = $this->gateways->get($payment->gateway);
            if (null === $gateway) {
                global $wpdb;
                (new UnregisteredPaymentExpiry($wpdb, $this->booking_payment, $this->logger, $this->payment_repo, $this->gateways))->expire($payment, $now, $threshold);
            } elseif ($payment->created_at < $threshold && $gateway->cleanup($payment)) {
                $failure = $this->mark_payment_failed($payment);
                $this->discard_booking($payment);
            }
        } catch (Throwable $e) {
            $failure ??= $e;
            $this->logger->warning('PendingBookingPaymentCleanupTask: error processing booking.', array('booking_id' => $payment->booking_id, 'error' => $e->getMessage()));
        }
        if (null !== $failure) {
            $this->record_item_failure($failure);
        }
    }
    /**
     * Report a write failure to the caller while allowing discard to proceed.
     *
     * @param Payment $payment Payment entity.
     */
    private function mark_payment_failed(Payment $payment): ?Throwable
    {
        try {
            $this->booking_payment->on_payment_failed_for_payment((int) $payment->id);
            return null;
        } catch (Throwable $e) {
            $this->logger->warning('PendingBookingPaymentCleanupTask: could not record the payment failure, proceeding with soft-delete.', array('booking_id' => $payment->booking_id, 'payment_id' => $payment->id, 'gateway' => $payment->gateway, 'error' => $e->getMessage()));
            return $e;
        }
    }
    /**
     * Soft-delete the abandoned booking if still eligible.
     *
     * @param Payment $payment Payment entity.
     */
    private function discard_booking(Payment $payment): void
    {
        if ($this->discarder()->discard($payment->booking_id)) {
            $this->logger->info('PendingBookingPaymentCleanupTask: soft-deleted abandoned booking.', array('booking_id' => $payment->booking_id, 'payment_id' => $payment->id, 'gateway' => $payment->gateway));
        }
    }
    /**
     * The shared discard of an abandoned checkout (AMST-400 R13).
     */
    private function discarder(): AbandonedCheckoutDiscarderInterface
    {
        global $wpdb;
        return new WpdbAbandonedCheckoutDiscarder($wpdb, $this->logger);
    }
}
