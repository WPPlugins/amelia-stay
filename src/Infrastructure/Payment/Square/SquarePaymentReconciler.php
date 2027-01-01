<?php

/**
 * Settles a Square payment the checkout left pending.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\BookingPaymentService;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\ChargeAttempt;
use AmeliaStay\Domain\Payment\ValueObject\CapturedPayment;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Used by PendingBookingPaymentCleanupTask for Square rows still pending after the grace period.
 *
 * Square charges at checkout, so such a row means the result was not recorded: the request
 * ended after the charge, both answers were lost, or the payment had not completed yet (a bank
 * debit clears days later). A row with a Square payment ID is asked about by ID; an attempt
 * stored without one is looked up by booking (SquarePayments::find()) and gets the ID it finds.
 * Completed payments, bank debits included, are recorded through the booking payment flow;
 * failed, canceled or fully refunded ones expire, and so does an attempt Square has no payment
 * for. Lookup failures propagate to the task's per-payment skip-and-log boundary.
 */
final class SquarePaymentReconciler
{
    /**
     * @var SquareAdapter
     */
    private \AmeliaStay\Infrastructure\Payment\Square\SquareAdapter $square;
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BookingPaymentService
     */
    private BookingPaymentService $booking_payment;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Constructor.
     *
     * @param SquareAdapter              $square          Square adapter.
     * @param PaymentRepositoryInterface $payments        Payment persistence.
     * @param BookingPaymentService      $booking_payment Booking payment state machine.
     * @param LoggerInterface            $logger          Logger.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Square\SquareAdapter $square, PaymentRepositoryInterface $payments, BookingPaymentService $booking_payment, LoggerInterface $logger)
    {
        $this->square = $square;
        $this->payments = $payments;
        $this->booking_payment = $booking_payment;
        $this->logger = $logger;
    }
    /**
     * Record a completed payment; tell whether the payment and its booking can expire.
     *
     * @param Payment $payment Stale pending Square payment.
     */
    public function can_expire(Payment $payment): bool
    {
        $this->square->set_credentials(\AmeliaStay\Infrastructure\Payment\Square\SquarePropertyCredentials::load($payment->property_id));
        if (!ChargeAttempt::is_unresolved($payment)) {
            return $this->apply($payment, $this->square->payments()->reconciled((string) $payment->gateway_transaction_id));
        }
        $found = $this->find_attempt($payment);
        if (null === $found) {
            return \false;
        }
        if (array() === $found) {
            // Past the grace period and Square has no payment for it: nothing was charged.
            return \true;
        }
        $recorded = $payment->with_gateway_transaction_id($found['payment_id']);
        $this->payments->save($recorded);
        return $this->apply($recorded, $found);
    }
    /**
     * The Square payment of an attempt stored without its ID.
     *
     * @param Payment $payment Unresolved attempt.
     * @return array{payment_id: string, status: string, amount: int|null, currency: string|null, charge_id: string|null}|array{}|null
     *         The payment; an empty array when Square has none; null when several match.
     */
    private function find_attempt(Payment $payment): ?array
    {
        $found = array();
        foreach ($this->square->payments()->find((string) $payment->booking_id, $payment->amount_cents, $payment->currency, $payment->created_at) as $candidate) {
            // A payment another row of this site holds is not this attempt's.
            $holder = $this->payments->find_by_gateway_transaction_id($candidate['payment_id'], 'square');
            if (null === $holder || $holder->id === $payment->id) {
                $found[] = $candidate;
            }
        }
        if (\count($found) > 1) {
            // Another site connected to the same seller can have a booking with the same ID.
            $this->logger->warning('PendingBookingPaymentCleanupTask: several Square payments match the attempt, skipping.', array('booking_id' => $payment->booking_id, 'payment_id' => $payment->id, 'square_ids' => \array_column($found, 'payment_id')));
            return null;
        }
        return $found[0] ?? array();
    }
    /**
     * Record a completed Square payment; tell whether a failed one can expire.
     *
     * @param Payment                                                                                                    $payment Pending Square payment.
     * @param array{payment_id: string, status: string, amount: int|null, currency: string|null, charge_id: string|null} $state   Square state.
     */
    private function apply(Payment $payment, array $state): bool
    {
        if ('failed' === $state['status']) {
            return \true;
        }
        if ('succeeded' === $state['status'] && (null === $state['amount'] || null === $state['currency'])) {
            $this->booking_payment->on_payment_capture_unverified((int) $payment->id, $state['charge_id']);
        } elseif ('succeeded' === $state['status']) {
            $this->booking_payment->on_payment_captured((int) $payment->id, new CapturedPayment($state['amount'], $state['currency'], $state['charge_id']));
        }
        return \false;
    }
}
