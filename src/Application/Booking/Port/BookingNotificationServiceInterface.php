<?php

/**
 * Port for booking lifecycle notification dispatch.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Guest\Entity\Guest;
/**
 * Port for outbound booking lifecycle notification delivery.
 */
interface BookingNotificationServiceInterface
{
    /**
     * Send guest/admin confirmation emails and queue scheduled reminders.
     *
     * Also clears any stale pending notifications before queuing new ones,
     * making the operation idempotent on duplicate hook fires.
     *
     * @param Booking              $booking      Confirmed booking aggregate.
     * @param Guest                $guest        Booking guest.
     * @param array<string, mixed> $merge_fields Template merge data.
     */
    public function send_booking_confirmed(Booking $booking, Guest $guest, array $merge_fields): void;
    /**
     * Send cancellation confirmation to the guest.
     *
     * @param Booking              $booking      Cancelled booking aggregate.
     * @param Guest                $guest        Booking guest.
     * @param array<string, mixed> $merge_fields Template merge data.
     */
    public function send_booking_cancelled(Booking $booking, Guest $guest, array $merge_fields): void;
    /**
     * Queue new scheduled email reminders after stay dates change.
     *
     * @param Booking              $booking      Booking aggregate with updated dates.
     * @param Guest                $guest        Booking guest.
     * @param array<string, mixed> $merge_fields Template merge data.
     */
    public function queue_reminders(Booking $booking, Guest $guest, array $merge_fields): void;
    /**
     * Delete all pending notification queue rows for a booking.
     *
     * Called before the guest lookup so it runs even when the guest record
     * is missing or the booking has already been processed.
     *
     * @param int $booking_id Booking primary key.
     */
    public function delete_pending_notifications(int $booking_id): void;
    /**
     * Send only the staff late-payment notice.
     *
     * @param Booking              $booking Lost booking.
     * @param array<string, mixed> $merge_fields Booking and payment data.
     */
    public function send_late_payment_notice(Booking $booking, array $merge_fields): void;
    /**
     * Queue the staff notice for a gateway payment that could not be verified.
     *
     * @param Booking              $booking Cancelled booking.
     * @param array<string, mixed> $merge_fields Booking and payment data.
     */
    public function queue_unverified_payment_notice(Booking $booking, array $merge_fields): void;
}
