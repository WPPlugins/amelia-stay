<?php

/**
 * Listens to booking lifecycle hooks and dispatches email notifications.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Listener;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\BookingNotificationServiceInterface;
use AmeliaStay\Application\Booking\Service\BookingMergeFieldsBuilder;
use AmeliaStay\Application\Setup\Service\DemoRunContext;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Finance\ValueObject\RefundResult;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\CapturedPayment;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Wires booking events to the notification port.
 *
 * No notification logic lives inside the booking domain classes — this keeps the
 * booking layer decoupled from the email layer. All notification triggers are
 * fired via WordPress action hooks and handled here.
 *
 * Concrete notification delivery (email send, queue, WP options) is handled by
 * the injected {@see BookingNotificationServiceInterface} implementation.
 */
final class BookingNotificationListener
{
    /**
     * @var BookingRepositoryInterface|null
     */
    private ?BookingRepositoryInterface $bookings = null;
    /**
     * Notification service port.
     *
     * @var BookingNotificationServiceInterface
     */
    private BookingNotificationServiceInterface $notification_service;
    /**
     * Merge fields builder.
     *
     * @var BookingMergeFieldsBuilder
     */
    private BookingMergeFieldsBuilder $merge_fields_builder;
    /**
     * Guest repository.
     *
     * @var GuestRepositoryInterface
     */
    private GuestRepositoryInterface $guests;
    /**
     * PSR-3 logger.
     *
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Constructor.
     *
     * @param BookingNotificationServiceInterface $notification_service Notification port.
     * @param BookingMergeFieldsBuilder           $merge_fields_builder Merge fields assembler.
     * @param GuestRepositoryInterface            $guests               Guest repository.
     * @param LoggerInterface                     $logger               PSR-3 logger.
     * @param BookingRepositoryInterface|null     $bookings             Bookings, also discarded ones; without it no unverified-payment notice is queued.
     */
    public function __construct(BookingNotificationServiceInterface $notification_service, BookingMergeFieldsBuilder $merge_fields_builder, GuestRepositoryInterface $guests, LoggerInterface $logger, ?BookingRepositoryInterface $bookings = null)
    {
        $this->bookings = $bookings;
        $this->notification_service = $notification_service;
        $this->merge_fields_builder = $merge_fields_builder;
        $this->guests = $guests;
        $this->logger = $logger;
    }
    /**
     * Handle the `ameliastay_booking_confirmed` hook.
     *
     * Delegates send + queue to the notification service.
     *
     * @param Booking $booking Confirmed booking aggregate.
     */
    public function on_booking_confirmed(Booking $booking): void
    {
        // Demo bookings are made for looking around: nobody is written to about them.
        if (DemoRunContext::is_active()) {
            return;
        }
        $guest = $this->load_guest($booking);
        if (null === $guest) {
            return;
        }
        $merge_fields = $this->merge_fields_builder->build($booking, $guest);
        $this->notification_service->send_booking_confirmed($booking, $guest, $merge_fields);
    }
    /**
     * Handle the `ameliastay_booking_cancelled` hook.
     *
     * Deletes pending queue rows first so the cleanup runs even when the
     * guest record is missing, then sends the cancellation email.
     *
     * @param Booking           $booking    Cancelled booking aggregate.
     * @param RefundResult|null $settlement Fee, refund and amount due; null when unknown.
     */
    public function on_booking_cancelled(Booking $booking, ?RefundResult $settlement = null): void
    {
        if (DemoRunContext::is_active()) {
            return;
        }
        // Must run before guest lookup — executes even when the guest is missing.
        if (null !== $booking->id) {
            $this->notification_service->delete_pending_notifications($booking->id);
        }
        $guest = $this->load_guest($booking);
        if (null === $guest) {
            return;
        }
        $merge_fields = $this->merge_fields_builder->build($booking, $guest);
        if (null !== $settlement) {
            $merge_fields = \array_merge($merge_fields, $this->merge_fields_builder->settlement_fields($settlement));
        }
        $this->notification_service->send_booking_cancelled($booking, $guest, $merge_fields);
    }
    /**
     * Handle the `ameliastay_booking_dates_changed` hook.
     *
     * @param Booking $booking Booking aggregate with updated stay dates.
     */
    public function on_booking_dates_changed(Booking $booking): void
    {
        $this->on_booking_details_changed($booking);
    }
    /**
     * Handle the `ameliastay_booking_details_changed` hook.
     *
     * Deletes stale scheduled queue rows, then re-queues them with the current
     * dates, type and price. Only a confirmed or checked-in stay has scheduled
     * emails: for any other status the rows are only deleted.
     *
     * @param Booking $booking Booking aggregate whose emailed details changed.
     */
    public function on_booking_details_changed(Booking $booking): void
    {
        if (null === $booking->id) {
            return;
        }
        $this->notification_service->delete_pending_notifications($booking->id);
        if (!\in_array($booking->status, array(BookingStatus::Confirmed(), BookingStatus::CheckedIn()), \true)) {
            return;
        }
        $guest = $this->load_guest($booking);
        if (null === $guest) {
            return;
        }
        $merge_fields = $this->merge_fields_builder->build($booking, $guest);
        $this->notification_service->queue_reminders($booking, $guest, $merge_fields);
    }
    /**
     * Handle the `ameliastay_booking_no_show` hook.
     *
     * The emails still queued for a guest who never arrived are deleted.
     *
     * @param Booking $booking Booking marked as no-show.
     */
    public function on_booking_no_show(Booking $booking): void
    {
        if (null !== $booking->id) {
            $this->notification_service->delete_pending_notifications($booking->id);
        }
    }
    /**
     * Load guest by id from the booking; log and return null if not found.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return Guest|null
     */
    private function load_guest(Booking $booking): ?Guest
    {
        $guest = $this->guests->find_by_id(new EntityId($booking->guest_id));
        if (null === $guest) {
            $this->logger->warning('BookingNotificationListener: guest not found, skipping notification', array('booking_id' => $booking->id, 'guest_id' => $booking->guest_id));
        }
        return $guest;
    }
    /**
     * Notify staff about a committed late capture without any guest lifecycle effects.
     *
     * @param Booking              $booking Lost booking.
     * @param Payment              $payment Recorded capture.
     * @param string               $reason Capture outcome reason.
     * @param CapturedPayment|null $captured Gateway evidence, absent when unverified.
     */
    public function on_payment_captured_for_lost_booking(Booking $booking, Payment $payment, string $reason, ?CapturedPayment $captured): void
    {
        if (DemoRunContext::is_active()) {
            return;
        }
        $guest = $this->guests->find_by_id(new EntityId($booking->guest_id));
        $this->notification_service->send_late_payment_notice($booking, $this->merge_fields_builder->late_payment_fields($booking, $guest, $payment, $reason, $captured));
    }
    /**
     * Tell staff that a gateway payment could not be verified because its gateway was not
     * available, and that its booking was cancelled; the guest is not written to.
     *
     * @param Payment $payment Payment the cleanup failed with the reason `gateway_unavailable`.
     */
    public function on_payment_gateway_unavailable(Payment $payment): void
    {
        if (DemoRunContext::is_active() || null === $this->bookings) {
            return;
        }
        $booking = $this->bookings->find_by_id($payment->booking_id) ?? $this->bookings->find_discarded($payment->property_id, $payment->booking_id);
        if (null === $booking) {
            $this->logger->warning('BookingNotificationListener: booking not found, skipping the unverified payment notice', array('booking_id' => $payment->booking_id, 'payment_id' => $payment->id));
            return;
        }
        $guest = $this->guests->find_by_id(new EntityId($booking->guest_id));
        $this->notification_service->queue_unverified_payment_notice($booking, $this->merge_fields_builder->unverified_payment_fields($booking, $guest, $payment));
    }
}
