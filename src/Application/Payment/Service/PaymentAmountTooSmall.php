<?php

/**
 * Amount due below the payment gateway's minimum charge.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Service\GatewayMinimumAmounts;
use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
/**
 * One error for an amount the gateway cannot charge because it is too small, whether the
 * checkout finds it before the booking is written or the gateway refuses the charge.
 */
final class PaymentAmountTooSmall
{
    public const CODE = 'ameliastay_payment_amount_too_small';
    public const STATUS = 422;
    /**
     * Reject the checkout before anything is saved when the selected method cannot take the amount due now.
     *
     * @param string|null            $gateway      Selected method; null when nothing is paid now.
     * @param int                    $amount_cents Amount due now, in minor units.
     * @param string                 $currency     Booking (property) currency.
     * @param PaymentGatewayRegistry $gateways Registered payment methods.
     *
     * @throws BookingException When the amount is below the gateway's minimum.
     */
    public static function assert_chargeable(?string $gateway, int $amount_cents, string $currency, \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways): void
    {
        $policy = null === $gateway ? new GatewayAmountPolicy() : $gateways->amount_policy($gateway, $currency);
        if (null === $gateway || !$policy->is_below_minimum($amount_cents)) {
            return;
        }
        $exception = new BookingException(self::message(), self::CODE, self::STATUS, self::data($gateway, $amount_cents, $currency, $policy));
        throw $exception;
    }
    /**
     * The gateway refused the charge as too small.
     *
     * @param string              $gateway      Gateway name.
     * @param int                 $amount_cents Amount sent, in minor units.
     * @param string              $currency     Currency sent.
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @param \Throwable|null     $previous     Gateway error.
     */
    public static function refused(string $gateway, int $amount_cents, string $currency, GatewayAmountPolicy $policy, ?\Throwable $previous = null): PaymentException
    {
        return new PaymentException(self::message(), self::CODE, self::STATUS, self::data($gateway, $amount_cents, $currency, $policy), $previous);
    }
    /**
     * Guest-readable message.
     */
    private static function message(): string
    {
        return \__('The amount due now is below the minimum this payment method accepts. Choose another payment method or contact the property.', 'amelia-stay');
    }
    /**
     * Error data.
     *
     * @param string              $gateway      Gateway name.
     * @param int                 $amount_cents Amount due now.
     * @param string              $currency     Currency.
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @return array{gateway: string, minimum_amount_cents: int, amount_cents: int, currency: string}
     */
    private static function data(string $gateway, int $amount_cents, string $currency, GatewayAmountPolicy $policy): array
    {
        return array('gateway' => $gateway, 'minimum_amount_cents' => $policy->minimum ?? GatewayMinimumAmounts::SMALLEST_UNIT, 'amount_cents' => $amount_cents, 'currency' => \strtoupper($currency));
    }
}
