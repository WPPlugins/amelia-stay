<?php

/**
 * Admin payment refund actions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary;
use AmeliaStay\Domain\Payment\ReadModel\BookingRefundResult;
use AmeliaStay\Domain\Payment\ReadModel\PaymentRefundLine;
use AmeliaStay\Domain\Payment\ValueObject\RefundResult;
use AmeliaStay\Infrastructure\Payment\PropertyGatewayCredentials;
/**
 * Handles admin refund workflows outside the route controller.
 */
final class PaymentRefundAdminHandler
{
    /**
     * @var PaymentService
     */
    private PaymentService $payment_service;
    /**
     * Constructor.
     *
     * @param PaymentService $payment_service Payment service.
     */
    public function __construct(PaymentService $payment_service)
    {
        $this->payment_service = $payment_service;
    }
    /**
     * Refund all refundable payments for a booking in the given property.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @return array<string, mixed>
     * @throws PaymentException When the booking cannot be refunded.
     */
    public function refund_booking(int $property_id, int $booking_id): array
    {
        global $wpdb;
        $context = $this->load_gateway_credentials_for_booking($wpdb, $property_id, $booking_id);
        if (null === $context) {
            throw new PaymentException(\esc_html__('Booking not found.', 'amelia-stay'), 'ameliastay_booking_not_found', 404);
        }
        $credentials = $context['credentials'];
        $this->assert_gateway_configured($credentials);
        return $this->booking_refund_response($this->payment_service->refund_booking($context['property_id'], $booking_id, $credentials, self::actor_id()));
    }
    /**
     * Refund one payment row in the given property.
     *
     * @param int $property_id Property scope.
     * @param int $payment_id  Payment id.
     *
     * @return array<string, mixed>
     * @throws PaymentException When the payment cannot be refunded.
     */
    public function refund_payment(int $property_id, int $payment_id): array
    {
        global $wpdb;
        $payment = $this->payment_service->find_payment($payment_id);
        if ((($nullsafeVariable1 = $payment) ? $nullsafeVariable1->property_id : null) !== $property_id) {
            throw $this->payment_not_found();
        }
        $credentials = $this->load_gateway_credentials_for_payment($wpdb, $property_id, $payment_id);
        if (null === $credentials) {
            throw $this->payment_property_not_found();
        }
        $this->assert_gateway_configured(PropertyGatewayCredentials::for_refund_of($credentials, $payment->gateway));
        $result = $this->payment_service->refund_payment($property_id, $payment_id, $credentials, self::actor_id());
        $payment = $this->payment_service->find_payment($payment_id);
        return $this->payment_refund_response($payment_id, $result, $payment);
    }
    /**
     * Load gateway credentials for a booking in the given property.
     *
     * @param object $wpdb        WordPress database object.
     * @param int    $property_id Property scope.
     * @param int    $booking_id  Booking primary key.
     *
     * @return array{property_id:int,credentials:array<string,string>}|null Refund context,
     *                                                             or null when the booking is not in the property.
     */
    private function load_gateway_credentials_for_booking(object $wpdb, int $property_id, int $booking_id): ?array
    {
        $row = $wpdb->get_row($wpdb->prepare('SELECT b.property_id, p.*
				 FROM %i b
				 JOIN %i p ON p.id = b.property_id
				 WHERE b.id = %d AND b.property_id = %d
				 LIMIT 1', $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_properties', $booking_id, $property_id), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        return array('property_id' => (int) $row['property_id'], 'credentials' => PropertyGatewayCredentials::from_row($row));
    }
    /**
     * Load gateway credentials for a payment row in the given property.
     *
     * @param object $wpdb        WordPress database object.
     * @param int    $property_id Property scope.
     * @param int    $payment_id  Payment primary key.
     *
     * @return array<string, string>|null Credentials, or null when the payment is not in the property.
     */
    private function load_gateway_credentials_for_payment(object $wpdb, int $property_id, int $payment_id): ?array
    {
        $row = $wpdb->get_row($wpdb->prepare('SELECT p.*
				 FROM %i pay
				 JOIN %i p ON p.id = pay.property_id
				 WHERE pay.id = %d AND pay.property_id = %d AND pay.deleted_at IS NULL
				 LIMIT 1', $wpdb->prefix . 'amst_payments', $wpdb->prefix . 'amst_properties', $payment_id, $property_id), \ARRAY_A);
        return \is_array($row) ? PropertyGatewayCredentials::from_row($row) : null;
    }
    /**
     * Assert at least one gateway credential exists.
     *
     * @param array<string, string> $credentials Gateway credentials.
     *
     * @throws PaymentException When no gateway is configured.
     */
    private function assert_gateway_configured(array $credentials): void
    {
        foreach ($credentials as $credential) {
            if ('' !== $credential) {
                return;
            }
        }
        throw new PaymentException(\esc_html__('Payment gateway is not configured for this property.', 'amelia-stay'), 'ameliastay_payment_gateway_not_configured', 422);
    }
    /**
     * Build booking refund response.
     *
     * @param BookingRefundResult $result Refund result.
     *
     * @return array<string, mixed>
     */
    private function booking_refund_response(BookingRefundResult $result): array
    {
        return array('booking_id' => $result->booking_id, 'amount_refunded_cents' => $result->amount_refunded_cents, 'summary' => $this->payment_summary_response($result->summary), 'payments' => \array_map(fn(PaymentRefundLine $line): array => $this->payment_refund_line_response($line), $result->payments));
    }
    /**
     * Build payment refund response.
     *
     * @param int          $payment_id Payment id.
     * @param RefundResult $result     Refund result.
     * @param Payment|null $payment    Updated payment.
     *
     * @return array<string, mixed>
     */
    private function payment_refund_response(int $payment_id, RefundResult $result, ?Payment $payment): array
    {
        return array('payment_id' => $payment_id, 'refund_id' => $result->refund_id, 'amount_refunded_cents' => $result->amount_refunded_cents, 'refunded_amount_cents' => null !== $payment ? $payment->refunded_amount_cents : $result->amount_refunded_cents, 'retained_amount_cents' => null !== $payment ? $payment->settlement->retained_amount_cents : 0, 'settlement_reason' => null !== $payment ? $payment->settlement->reason : 'refunded', 'status' => null !== $payment ? $payment->effective_status()->value : $result->resulting_status->value);
    }
    /**
     * Build summary response.
     *
     * @param BookingPaymentSummary $summary Payment summary.
     *
     * @return array<string, mixed>
     */
    private function payment_summary_response(BookingPaymentSummary $summary): array
    {
        return array('booking_id' => $summary->booking_id, 'paid_amount_cents' => $summary->paid_amount_cents, 'refunded_amount_cents' => $summary->refunded_amount_cents, 'retained_amount_cents' => $summary->retained_amount_cents, 'effective_status' => $summary->effective_status->value, 'payment_count' => $summary->payment_count);
    }
    /**
     * Build payment refund line response.
     *
     * @param PaymentRefundLine $line Refund line.
     *
     * @return array<string, mixed>
     */
    private function payment_refund_line_response(PaymentRefundLine $line): array
    {
        return array('payment_id' => $line->payment_id, 'refund_id' => $line->refund_id, 'amount_refunded_cents' => $line->amount_refunded_cents, 'refunded_amount_cents' => $line->refunded_amount_cents, 'retained_amount_cents' => $line->retained_amount_cents, 'settlement_reason' => $line->settlement_reason, 'status' => $line->status->value);
    }
    /**
     * Admin who started the refund.
     */
    private static function actor_id(): ?int
    {
        $user_id = \get_current_user_id();
        return $user_id > 0 ? $user_id : null;
    }
    /**
     * Payment not found exception.
     */
    private function payment_not_found(): PaymentException
    {
        return new PaymentException(\esc_html__('No payment record found for this booking.', 'amelia-stay'), 'ameliastay_payment_not_found', 404);
    }
    /**
     * Payment property not found exception.
     */
    private function payment_property_not_found(): PaymentException
    {
        return new PaymentException(\esc_html__('Payment property credentials could not be found.', 'amelia-stay'), 'ameliastay_payment_property_not_found', 404);
    }
}
