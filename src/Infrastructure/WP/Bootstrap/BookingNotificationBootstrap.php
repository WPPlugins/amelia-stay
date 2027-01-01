<?php

/**
 * Registers booking lifecycle hooks for email notifications.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Listener\BookingNotificationListener;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\CapturedPayment;
use AmeliaStay\Domain\Finance\ValueObject\RefundResult;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Thin bootstrap: registers WordPress action hooks for booking notification emails.
 *
 * Listener resolution is deferred to the first hook invocation so the DI
 * container is not built until a REST request is processed.
 */
final class BookingNotificationBootstrap
{
    /**
     * PSR-3 logger for catch-block error reporting.
     *
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Constructor.
     *
     * @param LoggerInterface $logger PSR-3 logger.
     */
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }
    /**
     * Register action hooks for all tracked booking events.
     *
     * @param LoggerInterface $logger PSR-3 logger passed to the bootstrap instance.
     */
    public static function register_hooks(LoggerInterface $logger): void
    {
        $instance = new self($logger);
        \add_action('ameliastay_payment_captured_for_lost_booking', array($instance, 'on_payment_captured_for_lost_booking'), 10, 4);
        \add_action('ameliastay_booking_confirmed', array($instance, 'on_booking_confirmed'));
        \add_action('ameliastay_booking_cancelled', array($instance, 'on_booking_cancelled'), 10, 2);
        \add_action('ameliastay_booking_dates_changed', array($instance, 'on_booking_dates_changed'));
        \add_action('ameliastay_booking_details_changed', array($instance, 'on_booking_details_changed'));
        \add_action('ameliastay_booking_no_show', array($instance, 'on_booking_no_show'));
        \add_action('ameliastay_payment_gateway_unavailable', array($instance, 'on_payment_gateway_unavailable'));
    }
    /**
     * Callback for `ameliastay_booking_confirmed`.
     *
     * @param Booking $booking Confirmed booking aggregate.
     */
    public function on_booking_confirmed(Booking $booking): void
    {
        try {
            \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope::run(static fn() => self::resolve_listener()->on_booking_confirmed($booking));
        } catch (\Throwable $e) {
            $this->logger->error('AmeliaStay: on_booking_confirmed notification failed: ' . $e->getMessage());
        }
    }
    /**
     * Callback for `ameliastay_booking_cancelled`.
     *
     * @param Booking           $booking    Cancelled booking aggregate.
     * @param RefundResult|null $settlement Fee, refund and amount due from the cancellation.
     */
    public function on_booking_cancelled(Booking $booking, ?RefundResult $settlement = null): void
    {
        try {
            \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope::run(static fn() => self::resolve_listener()->on_booking_cancelled($booking, $settlement));
        } catch (\Throwable $e) {
            $this->logger->error('AmeliaStay: on_booking_cancelled notification failed: ' . $e->getMessage());
        }
    }
    /**
     * Callback for `ameliastay_booking_dates_changed`.
     *
     * @param Booking $booking Booking aggregate with updated stay dates.
     */
    public function on_booking_dates_changed(Booking $booking): void
    {
        try {
            \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope::run(static fn() => self::resolve_listener()->on_booking_dates_changed($booking));
        } catch (\Throwable $e) {
            $this->logger->error('AmeliaStay: on_booking_dates_changed notification failed: ' . $e->getMessage());
        }
    }
    /**
     * Callback for `ameliastay_booking_details_changed`.
     *
     * @param Booking $booking Booking aggregate whose emailed details changed.
     */
    public function on_booking_details_changed(Booking $booking): void
    {
        try {
            \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope::run(static fn() => self::resolve_listener()->on_booking_details_changed($booking));
        } catch (\Throwable $e) {
            $this->logger->error('AmeliaStay: on_booking_details_changed notification failed: ' . $e->getMessage());
        }
    }
    /**
     * Callback for `ameliastay_booking_no_show`; the settlement argument is not needed.
     *
     * @param Booking $booking Booking marked as no-show.
     */
    public function on_booking_no_show(Booking $booking): void
    {
        try {
            self::resolve_listener()->on_booking_no_show($booking);
        } catch (\Throwable $e) {
            $this->logger->error('AmeliaStay: on_booking_no_show notification failed: ' . $e->getMessage());
        }
    }
    /**
     * Resolve the listener from the shared DI container.
     *
     * @return BookingNotificationListener
     *
     * @throws \RuntimeException When listener is not registered in container.
     */
    private static function resolve_listener(): BookingNotificationListener
    {
        $listener = ContainerFactory::get_container()->get(BookingNotificationListener::class);
        if (!$listener instanceof BookingNotificationListener) {
            throw new \RuntimeException('BookingNotificationListener not found in container.');
        }
        return $listener;
    }
    /**
     * Handle the committed late-payment notification without affecting capture reporting.
     *
     * @param Booking              $booking Lost booking.
     * @param Payment              $payment Recorded capture.
     * @param string               $reason Capture outcome reason.
     * @param CapturedPayment|null $captured Gateway evidence, absent when unverified.
     */
    public function on_payment_captured_for_lost_booking(Booking $booking, Payment $payment, string $reason, ?CapturedPayment $captured): void
    {
        try {
            \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope::run(static fn() => self::resolve_listener()->on_payment_captured_for_lost_booking($booking, $payment, $reason, $captured));
        } catch (\Throwable $error) {
            $this->logger->error('AmeliaStay: late payment notification failed: ' . $error->getMessage());
        }
    }
    /**
     * Callback for `ameliastay_payment_gateway_unavailable`; a failure never stops the cleanup.
     *
     * @param Payment $payment Payment that could not be verified.
     */
    public function on_payment_gateway_unavailable(Payment $payment): void
    {
        try {
            \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope::run(static fn() => self::resolve_listener()->on_payment_gateway_unavailable($payment));
        } catch (\Throwable $error) {
            $this->logger->error('AmeliaStay: unverified payment notification failed: ' . $error->getMessage());
        }
    }
}
