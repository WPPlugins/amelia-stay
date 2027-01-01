<?php

/**
 * Gateway-specific public configuration, with no secret credentials.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Application\Booking\Command\SquareBookingOptions;
use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
/** Public payload factories registered in the core descriptors. */
final class CoreGatewayPublicConfig
{
    /**
     * Public square configuration.
     *
     * @param SquareBookingOptions $options Enabled options.
     * @param GatewayAmountPolicy  $policy Currency rules.
     * @param ApplePayDomains|null $apple_pay Apple Pay availability.
     * @return array<string,mixed>
     */
    public static function square(SquareBookingOptions $options, GatewayAmountPolicy $policy, ?ApplePayDomains $apple_pay): array
    {
        return \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration::public_config($options, $policy, $apple_pay);
    }
}
