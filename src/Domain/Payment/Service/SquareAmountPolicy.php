<?php

/**
 * Square currency amount policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
/** Square takes the smallest denomination of each currency. */
final class SquareAmountPolicy
{
    /**
     * Policy for a currency.
     *
     * @param string $currency ISO 4217 code.
     */
    public static function for_currency(string $currency): GatewayAmountPolicy
    {
        $decimals = \AmeliaStay\Domain\Payment\Service\CurrencyAmountDecimals::for_currency($currency);
        return new GatewayAmountPolicy($decimals, 1, \AmeliaStay\Domain\Payment\Service\GatewayMinimumAmounts::smallest_step($decimals, 1));
    }
}
