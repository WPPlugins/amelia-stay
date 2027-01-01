<?php

/**
 * Payment-related WordPress hook bootstrap.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Domain\Finance\ValueObject\RefundResult as CancellationRefundResult;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Payment\PropertyGatewayCredentials;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Registers payment hooks after WordPress and the DI container are available.
 */
final class PaymentHookBootstrap
{
    /**
     * Register the action that issues a gateway refund when a booking is cancelled.
     */
    public static function register_hooks(): void
    {
        \add_action('ameliastay_booking_cancelled', static function ($booking, $refund = null): void {
            self::handle_booking_cancelled($booking, $refund);
        }, 10, 2);
        \add_action('ameliastay_booking_no_show', static function ($booking, $settlement = null): void {
            self::handle_booking_no_show($booking, $settlement);
        }, 10, 2);
    }
    /**
     * Handle booking cancellation settlement.
     *
     * @param mixed $booking Booking payload.
     * @param mixed $refund  Cancellation refund result.
     */
    private static function handle_booking_cancelled($booking, $refund = null): void
    {
        $booking_id = self::booking_id_from_payload($booking);
        $property_id = self::property_id_from_payload($booking);
        if ($booking_id <= 0 || $property_id <= 0) {
            return;
        }
        $retained = $refund instanceof CancellationRefundResult ? $refund->retained_amount()->amount_cents() : 0;
        $reason = $retained > 0 ? 'cancellation_penalty' : 'refunded';
        self::settle_booking_payment($property_id, $booking_id, $retained, $reason);
    }
    /**
     * Handle booking no-show settlement.
     *
     * @param mixed $booking    Booking payload.
     * @param mixed $settlement No-show settlement result.
     */
    private static function handle_booking_no_show($booking, $settlement = null): void
    {
        $booking_id = self::booking_id_from_payload($booking);
        $property_id = self::property_id_from_payload($booking);
        if ($booking_id <= 0 || $property_id <= 0) {
            return;
        }
        $retained = $settlement instanceof CancellationRefundResult ? $settlement->retained_amount()->amount_cents() : 0;
        self::settle_booking_payment($property_id, $booking_id, $retained, 'no_show_fee');
    }
    /**
     * Extract booking id from a hook payload.
     *
     * @param mixed $booking Booking payload.
     */
    private static function booking_id_from_payload($booking): int
    {
        if (!\is_object($booking) || !isset($booking->id)) {
            return 0;
        }
        return (int) $booking->id;
    }
    /**
     * Extract property id from a hook payload.
     *
     * @param mixed $booking Booking payload.
     */
    private static function property_id_from_payload($booking): int
    {
        if (!\is_object($booking) || !isset($booking->property_id)) {
            return 0;
        }
        return (int) $booking->property_id;
    }
    /**
     * Settle the payment for a booking.
     *
     * @param int    $property_id     Property scope.
     * @param int    $booking_id      Booking primary key.
     * @param int    $retained_cents  Amount retained in cents.
     * @param string $reason          Settlement reason.
     */
    private static function settle_booking_payment(int $property_id, int $booking_id, int $retained_cents, string $reason): void
    {
        try {
            global $wpdb;
            $container = ContainerFactory::get_container();
            $payment_repo = $container->get(PaymentRepositoryInterface::class);
            $payments = $payment_repo->find_refundable_by_booking_id($property_id, $booking_id);
            if (array() === $payments) {
                return;
            }
            $credentials = self::load_refund_credentials_for_booking($wpdb, $booking_id);
            $logger = $container->get(LoggerInterface::class);
            $left_out = self::unavailable_gateway_payments($credentials, $payments, $logger);
            $payments = \array_values(\array_filter($payments, static fn($payment): bool => !\in_array((int) $payment->id, $left_out, \true)));
            if (array() === $payments || !self::has_required_credentials($credentials, $payments, $retained_cents, $logger)) {
                return;
            }
            // A settlement triggered from an admin cancellation or no-show is attributed to that admin.
            $actor_id = \get_current_user_id();
            $payment_service = $container->get(PaymentService::class);
            $payment_service->settle_payment_for_booking($property_id, $booking_id, $retained_cents, $reason, $credentials, $actor_id > 0 ? $actor_id : null, $left_out);
        } catch (Throwable $e) {
            self::trigger_refund_error($booking_id, $e);
        }
    }
    /**
     * Whether settling the payment requires a gateway refund.
     *
     * @param object[] $payments       Payment entities.
     * @param int      $retained_cents Target retained amount.
     */
    private static function requires_gateway_refund(array $payments, int $retained_cents): bool
    {
        $refundable = 0;
        foreach ($payments as $payment) {
            $amount = isset($payment->amount_cents) ? (int) $payment->amount_cents : 0;
            $refunded = isset($payment->refunded_amount_cents) ? (int) $payment->refunded_amount_cents : 0;
            $refundable += \max(0, $amount - $refunded);
        }
        return $refundable - \min(\max(0, $retained_cents), $refundable) > 0;
    }
    /**
     * Load gateway credentials payload for cancellation refunds.
     *
     * @param object $wpdb       WordPress database object.
     * @param int    $booking_id Booking primary key.
     *
     * @return array<string, string>
     */
    private static function load_refund_credentials_for_booking(object $wpdb, int $booking_id): array
    {
        $row = $wpdb->get_row($wpdb->prepare('SELECT p.*
				 FROM %i b
				 JOIN %i p ON p.id = b.property_id
				 WHERE b.id = %d
				 LIMIT 1', $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_properties', $booking_id), \ARRAY_A);
        if (!\is_array($row)) {
            return array();
        }
        return PropertyGatewayCredentials::from_row($row);
    }
    /**
     * Ids of payments whose gateway cannot currently refund, including unregistered gateways. They
     * must not hold back the refunds of the booking's other payments, so they are left out of the settlement and each
     * is logged as a warning. Registered gateways add their own exclusions (PaymentGatewayCheckout::$excluded_refunds).
     *
     * @param array<string, string> $credentials Gateway credentials; empty for a gateway that cannot refund now.
     * @param object[]              $payments    Payment entities.
     * @param LoggerInterface       $logger      Logger.
     *
     * @return int[]
     */
    private static function unavailable_gateway_payments(array $credentials, array $payments, LoggerInterface $logger): array
    {
        $gateways = ContainerFactory::get_container()->get(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class);
        $left_out = array();
        foreach ($gateways->all() as $descriptor) {
            if (null !== $descriptor->checkout->excluded_refunds) {
                $left_out = array_merge($left_out, ($descriptor->checkout->excluded_refunds)($credentials, $payments, $logger));
            }
        }
        foreach ($payments as $payment) {
            $gateway = (string) ($payment->gateway ?? '');
            if ('' !== $gateway && null === $gateways->get($gateway)) {
                $left_out[] = (int) $payment->id;
                $logger->warning('PaymentHookBootstrap: gateway is not registered, so the settlement leaves this payment unrefunded.', array('payment_id' => (int) $payment->id, 'gateway' => $gateway));
            }
        }
        return $left_out;
    }
    /**
     * Whether every payment requiring a gateway call has credentials.
     *
     * @param array<string, string> $credentials Gateway credentials.
     * @param object[]              $payments    Payment entities.
     * @param int                   $retained    Target retained amount.
     * @param LoggerInterface|null  $logger      Logger.
     */
    private static function has_required_credentials(array $credentials, array $payments, int $retained, ?LoggerInterface $logger = null): bool
    {
        if (!self::requires_gateway_refund($payments, $retained)) {
            return \true;
        }
        foreach ($payments as $index => $payment) {
            $gateway = isset($payment->gateway) ? (string) $payment->gateway : '';
            if ('' === $gateway) {
                ($nullsafeVariable1 = $logger) ? $nullsafeVariable1->warning('PaymentHookBootstrap: payment gateway missing during refund credential check.', array('index' => $index, 'payment_id' => isset($payment->id) ? (int) $payment->id : null)) : null;
                return \false;
            }
            if ('' === ($credentials[$gateway] ?? '')) {
                ($nullsafeVariable2 = $logger) ? $nullsafeVariable2->warning('PaymentHookBootstrap: gateway not configured, so the settlement refunds nothing.', array('gateway' => $gateway, 'payment_id' => isset($payment->id) ? (int) $payment->id : null)) : null;
                return \false;
            }
        }
        return \true;
    }
    /**
     * Trigger a non-blocking refund failure notice.
     *
     * @param int       $booking_id Booking primary key.
     * @param Throwable $e          Refund failure.
     */
    private static function trigger_refund_error(int $booking_id, Throwable $e): void
    {
        \wp_trigger_error(__CLASS__, \esc_html(\sprintf(
            /* translators: 1: booking ID, 2: error message */
            \__('Amelia Stay: payment refund on cancellation failed for booking #%1$d: %2$s', 'amelia-stay'),
            $booking_id,
            $e->getMessage()
        )));
    }
}
