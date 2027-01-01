<?php

/**
 * New online payment record.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\PaymentType;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Builds the pending payment a checkout stores for a gateway.
 */
final class OnlinePayment
{
    /**
     * New pending online payment.
     *
     * @param int         $booking_id     Booking.
     * @param int         $property_id    Property.
     * @param string|null $transaction_id Gateway transaction ID; null while the gateway has not named it.
     * @param PaymentType $type           Charge mode.
     * @param int         $amount_cents   Amount.
     * @param string      $currency       Currency.
     * @param string      $gateway_name   Gateway key.
     */
    public static function pending(int $booking_id, int $property_id, ?string $transaction_id, PaymentType $type, int $amount_cents, string $currency, string $gateway_name): Payment
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $payment = new Payment($booking_id, $transaction_id, null, PaymentStatus::Pending(), $type, $amount_cents, \strtolower($currency), $now, $now);
        $payment->property_id = $property_id;
        $payment->gateway = $gateway_name;
        $payment->method = PaymentMethod::from_gateway($gateway_name);
        return $payment;
    }
}
