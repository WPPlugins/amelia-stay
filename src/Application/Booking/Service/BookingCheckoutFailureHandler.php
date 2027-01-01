<?php

/**
 * Failure recovery for a committed public checkout.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Exception\PaymentException;
/** Preserve gateway errors while reporting and discarding failed checkouts. */
final class BookingCheckoutFailureHandler
{
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingWorkflowPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface $bookings Booking persistence.
     * @param BookingWorkflowPorts       $workflow_ports Logging and events.
     */
    public function __construct(BookingRepositoryInterface $bookings, \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports)
    {
        $this->bookings = $bookings;
        $this->workflow_ports = $workflow_ports;
    }
    /**
     * Report the failure, attempt discard, and rethrow the original gateway error.
     *
     * A checkout whose charge may have taken the money (a Square answer that was lost) is kept
     * pending instead: PendingBookingPaymentCleanupTask confirms or expires it.
     *
     * @param Booking    $booking         Committed checkout.
     * @param \Throwable $exception       Initiating error.
     * @param bool       $charge_unknown  Whether a charge attempt of the booking has an unknown outcome.
     * @throws PaymentException Original or wrapped gateway failure.
     * @return never
     */
    public function discard(Booking $booking, \Throwable $exception, bool $charge_unknown = \false)
    {
        $this->workflow_ports->logger->error($charge_unknown ? 'Booking payment outcome unknown; keeping the checkout pending for reconciliation.' : 'Booking payment initiation failed; discarding checkout.', array('booking_id' => $booking->id, 'property_id' => $booking->property_id, 'exception_class' => get_class($exception), 'exception' => $exception));
        $this->report_and_discard_failed_checkout($booking, $exception, $charge_unknown);
        if ($exception instanceof PaymentException) {
            throw $exception;
        }
        $to_throw = new PaymentException(\esc_html__('Payment could not be started. Please start the booking again.', 'amelia-stay'), 'ameliastay_payment_initiation_failed', 502, array(), $exception);
        throw $to_throw;
    }
    /**
     * Attempt both post-commit actions without replacing the initiating error.
     *
     * @param Booking    $booking        Committed booking.
     * @param \Throwable $exception      Original gateway failure.
     * @param bool       $charge_unknown Keep the booking: the guest may have paid.
     */
    private function report_and_discard_failed_checkout(Booking $booking, \Throwable $exception, bool $charge_unknown): void
    {
        $actions = array('listener' => fn() => $this->workflow_ports->events->dispatch('ameliastay_booking_post_commit_error', $exception, $booking));
        if (!$charge_unknown) {
            $actions['discard'] = fn() => $this->bookings->discard($booking);
        }
        foreach ($actions as $action => $callback) {
            try {
                $callback();
            } catch (\Throwable $failure) {
                $this->workflow_ports->logger->error('Booking payment failure recovery action failed.', array('booking_id' => $booking->id, 'property_id' => $booking->property_id, 'action' => $action, 'exception_class' => get_class($failure), 'exception' => $failure));
            }
        }
    }
}
