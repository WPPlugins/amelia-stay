<?php

/**
 * Email-based implementation of BookingNotificationServiceInterface.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\BookingNotificationServiceInterface;
use AmeliaStay\Application\Booking\Port\ScheduledGuestEmailsInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Infrastructure\Email\Port\EmailQueueRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Dispatches booking lifecycle notifications via wp_mail and the email queue.
 *
 * Reads WordPress options for admin notification preferences; scheduled guest emails
 * and their send times come from a module bound to {@see ScheduledGuestEmailsInterface},
 * and none is queued without one. All
 * send/queue failures are logged as warnings without propagating exceptions, so a
 * notification failure never breaks the booking flow.
 */
class EmailBookingNotificationService implements BookingNotificationServiceInterface
{
    /**
     * @var LatePaymentStaffEmail
     */
    private \AmeliaStay\Infrastructure\Email\LatePaymentStaffEmail $late_payment_email;
    /**
     * Email sender/queuer.
     *
     * @var EmailService
     */
    private \AmeliaStay\Infrastructure\Email\EmailService $email_service;
    /**
     * Email queue persistence.
     *
     * @var EmailQueueRepositoryInterface
     */
    private EmailQueueRepositoryInterface $queue_repo;
    /**
     * PSR-3 logger.
     *
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Scheduled guest emails of the bound module and their send times; null without one.
     *
     * @var ScheduledGuestEmailsInterface|null
     */
    private ?ScheduledGuestEmailsInterface $scheduled_emails;
    /**
     * Clock for "is the send time still ahead" checks.
     *
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Cached settings for this service instance (avoid repeated JSON decode per request).
     *
     * @var PluginSettings|null
     */
    private ?PluginSettings $plugin_settings_cache = null;
    /**
     * Constructor.
     *
     * @param EmailService                       $email_service Email sender/queuer.
     * @param EmailQueueRepositoryInterface      $queue_repo    Queue persistence.
     * @param LoggerInterface                    $logger        PSR-3 logger.
     * @param ScheduledGuestEmailsInterface|null $scheduled_emails Scheduled guest emails of the bound module, null without one.
     * @param ClockProviderInterface             $clock         Current instant.
     * @param LatePaymentStaffEmail              $late_payment_email Code-owned staff template.
     */
    public function __construct(\AmeliaStay\Infrastructure\Email\EmailService $email_service, EmailQueueRepositoryInterface $queue_repo, LoggerInterface $logger, ?ScheduledGuestEmailsInterface $scheduled_emails, ClockProviderInterface $clock, \AmeliaStay\Infrastructure\Email\LatePaymentStaffEmail $late_payment_email)
    {
        $this->late_payment_email = $late_payment_email;
        $this->email_service = $email_service;
        $this->queue_repo = $queue_repo;
        $this->logger = $logger;
        $this->scheduled_emails = $scheduled_emails;
        $this->clock = $clock;
    }
    /**
     * {@inheritDoc}
     *
     * @param Booking              $booking      Confirmed booking aggregate.
     * @param Guest                $guest        Booking guest.
     * @param array<string, mixed> $merge_fields Template merge data.
     */
    public function send_booking_confirmed(Booking $booking, Guest $guest, array $merge_fields): void
    {
        $guest_email = $guest->get_email()->get_value();
        if ('' === $guest_email) {
            $this->maybe_send_admin_confirmation($booking, $merge_fields);
            if (null !== $booking->id) {
                $this->queue_repo->delete_pending_for_booking($booking->id);
            }
            return;
        }
        $sent = $this->email_service->send('booking_confirmation', $guest_email, $merge_fields, $booking->property_id);
        if (\false === $sent) {
            $this->log_send_failure('guest', 'booking_confirmation', $booking, $guest_email);
        }
        $this->maybe_send_admin_confirmation($booking, $merge_fields);
        // Clear stale pending rows so idempotent re-fires do not duplicate queue entries.
        if (null !== $booking->id) {
            $this->queue_repo->delete_pending_for_booking($booking->id);
        }
        $this->queue_module_emails($booking, $guest_email, $merge_fields);
    }
    /**
     * {@inheritDoc}
     *
     * @param Booking              $booking      Cancelled booking aggregate.
     * @param Guest                $guest        Booking guest.
     * @param array<string, mixed> $merge_fields Template merge data.
     */
    public function send_booking_cancelled(Booking $booking, Guest $guest, array $merge_fields): void
    {
        $guest_email = $guest->get_email()->get_value();
        if ('' === $guest_email) {
            return;
        }
        $sent = $this->email_service->send(\AmeliaStay\Infrastructure\Email\QueuedEmailTypes::CANCELLATION_CONFIRMATION, $guest_email, $merge_fields, $booking->property_id);
        if (\false === $sent) {
            $this->log_send_failure('guest', \AmeliaStay\Infrastructure\Email\QueuedEmailTypes::CANCELLATION_CONFIRMATION, $booking, $guest_email);
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param Booking              $booking      Booking aggregate with updated dates.
     * @param Guest                $guest        Booking guest.
     * @param array<string, mixed> $merge_fields Template merge data.
     */
    public function queue_reminders(Booking $booking, Guest $guest, array $merge_fields): void
    {
        $guest_email = $guest->get_email()->get_value();
        if ('' !== $guest_email) {
            $this->queue_module_emails($booking, $guest_email, $merge_fields);
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param int $booking_id Booking primary key.
     */
    public function delete_pending_notifications(int $booking_id): void
    {
        $this->queue_repo->delete_pending_for_booking($booking_id);
    }
    /**
     * Send admin booking_confirmation if the toggle is enabled.
     *
     * A failed admin send is logged as a warning but must not break the booking flow.
     *
     * @param Booking              $booking      Booking aggregate.
     * @param array<string, mixed> $merge_fields Merge fields for the template.
     */
    private function maybe_send_admin_confirmation(Booking $booking, array $merge_fields): void
    {
        $settings = $this->plugin_settings();
        if (!$settings->admin_notify_on_booking) {
            return;
        }
        $admin_email = $this->staff_email();
        if ('' === $admin_email) {
            return;
        }
        try {
            $sent = $this->email_service->send(\AmeliaStay\Infrastructure\Email\QueuedEmailTypes::STAFF_BOOKING_CONFIRMATION, $admin_email, $merge_fields, $booking->property_id);
            if (\false === $sent) {
                $this->log_send_failure('admin', \AmeliaStay\Infrastructure\Email\QueuedEmailTypes::STAFF_BOOKING_CONFIRMATION, $booking, $admin_email);
            }
        } catch (\AmeliaStay\Infrastructure\Email\TemplateNotFoundException $exception) {
            $this->logger->warning('Staff confirmation template missing or inactive.', array('booking_id' => $booking->id, 'property_id' => $booking->property_id));
        }
    }
    /**
     * Queue the scheduled guest emails of the bound module for a confirmed booking.
     *
     * Asks {@see ScheduledGuestEmailsInterface} which scheduled emails exist and when
     * they go out; an email whose send time is not ahead (a same-day booking, a past
     * check-out) is not queued. Without a module nothing is queued.
     *
     * @param Booking              $booking      Booking aggregate.
     * @param string               $guest_email  Guest email address.
     * @param array<string, mixed> $merge_fields Merge fields for templates.
     */
    private function queue_module_emails(Booking $booking, string $guest_email, array $merge_fields): void
    {
        if (null === $this->scheduled_emails) {
            return;
        }
        $now = $this->clock->now();
        foreach ($this->scheduled_emails->send_times($booking) as $template_key => $send_at) {
            if ($send_at > $now) {
                $this->email_service->queue($template_key, $guest_email, $merge_fields, $booking->property_id, $send_at, $booking->id);
            }
        }
    }
    /**
     * Log a warning when an outbound email send fails.
     *
     * @param string               $recipient_role Descriptive label, e.g. 'guest' or 'admin'.
     * @param string               $template_key   Template identifier.
     * @param Booking              $booking        Booking aggregate (supplies booking_id for context).
     * @param string               $email          Raw recipient address (masked before logging).
     * @param array<string, mixed> $context        Extra log context, e.g. payment id and error message.
     */
    private function log_send_failure(string $recipient_role, string $template_key, Booking $booking, string $email, array $context = array()): void
    {
        $this->logger->warning("EmailBookingNotificationService: {$recipient_role} {$template_key} send failed", \array_merge(array('booking_id' => $booking->id, 'recipient' => $this->mask_email($email)), $context));
    }
    /**
     * Mask the local-part of an email address for safe log output.
     *
     * @param string $email Raw email address.
     *
     * @return string Masked representation.
     */
    private function mask_email(string $email): string
    {
        $at = strpos($email, '@');
        if (\false === $at || 0 === $at) {
            return '***';
        }
        return '***' . substr($email, $at);
    }
    /**
     * Load plugin settings once per service instance.
     */
    private function plugin_settings(): PluginSettings
    {
        if (null === $this->plugin_settings_cache) {
            $this->plugin_settings_cache = PluginSettings::load();
        }
        return $this->plugin_settings_cache;
    }
    /**
     * Staff mailbox shared by ordinary confirmations and late captures.
     */
    private function staff_email(): string
    {
        $email = \trim($this->plugin_settings()->admin_notify_email);
        return '' !== $email ? $email : \trim((string) \get_option('admin_email', ''));
    }
    /**
     * Queue the unverified-payment notice to the staff mailbox, behind the new-booking toggle.
     *
     * Queued for now: the queue sends it on its next run, and a queue write inside the
     * cleanup's transaction is rolled back with it.
     *
     * @param Booking              $booking Cancelled booking.
     * @param array<string, mixed> $merge_fields Booking and payment data.
     */
    public function queue_unverified_payment_notice(Booking $booking, array $merge_fields): void
    {
        $context = array('booking_id' => $booking->id, 'payment_id' => isset($merge_fields['payment_id']) ? (int) $merge_fields['payment_id'] : null);
        if (!$this->plugin_settings()->admin_notify_on_booking) {
            return;
        }
        $recipient = $this->staff_email();
        if ('' === $recipient) {
            $this->logger->warning('Unverified payment staff email has no recipient.', $context);
            return;
        }
        try {
            $this->email_service->queue(\AmeliaStay\Infrastructure\Email\UnverifiedPaymentStaffEmail::TEMPLATE_KEY, $recipient, $merge_fields, $booking->property_id, $this->clock->now(), $booking->id);
        } catch (\Throwable $error) {
            $this->log_send_failure('admin', \AmeliaStay\Infrastructure\Email\UnverifiedPaymentStaffEmail::TEMPLATE_KEY, $booking, $recipient, $context + array('error' => $error->getMessage()));
        }
    }
    /**
     * Send the late-capture notice regardless of the new-booking toggle.
     *
     * @param Booking              $booking Lost booking.
     * @param array<string, mixed> $merge_fields Booking and payment data.
     */
    public function send_late_payment_notice(Booking $booking, array $merge_fields): void
    {
        $recipient = '';
        $payment_id = isset($merge_fields['payment_id']) ? (int) $merge_fields['payment_id'] : null;
        try {
            $recipient = $this->staff_email();
            if ('' === $recipient) {
                $this->logger->warning('Late payment staff email has no recipient.', array('booking_id' => $booking->id, 'payment_id' => $payment_id));
                return;
            }
            $email = $this->late_payment_email->render($booking->property_id, $merge_fields);
            if (!$this->email_service->send_rendered($email, $recipient)) {
                $this->log_send_failure('admin', 'staff_late_payment', $booking, $recipient, array('payment_id' => $payment_id));
            }
        } catch (\Throwable $error) {
            $this->log_send_failure('admin', 'staff_late_payment', $booking, $recipient, array('payment_id' => $payment_id, 'error' => $error->getMessage()));
        }
    }
}
