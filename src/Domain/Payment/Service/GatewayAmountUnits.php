<?php

/**
 * Conversion between plugin amounts and the amount units of each payment gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/**
 * The one place where a plugin amount becomes a gateway amount and back.
 *
 * Plugin amounts (`amount_cents`, `deposit_amount_cents`, `amst_payments.amount_cents`, …) are
 * integers in HUNDREDTHS of the currency's major unit for every currency (`Money` rounds
 * `amount * 100`), so ¥150 is 15000 and 12.345 KWD cannot be stored (12.35 KWD is 1235).
 * Gateways take the amount in their own unit for the currency. The amount policy of the gateway
 * (GatewayAmountPolicy) says how many decimals that unit has and which multiple can be charged:
 *
 * - Square (https://developer.squareup.com/docs/build-basics/working-with-monetary-amounts):
 *   the smallest denomination of the currency, i.e. ISO 4217 minor units.
 * - ISO 4217 minor units: SIX list one (https://www.six-group.com/en/products-services/financial-information/data-standards.html).
 *
 * Rounding: a plugin amount the gateway cannot represent (14974 hundredths of a yen) is rounded
 * half up to the gateway's smallest chargeable step (¥150). Two plugin amounts are the same
 * charge when they give the same gateway amount; reading back, the plugin amount that was
 * asked for is kept when the gateway took exactly its rounded value (reconcile()). Pricing
 * already rounds stored amounts to the currency's ISO minor unit (CurrencyMinorUnits), so this
 * rounding only changes an amount for a gateway whose step differs from that unit and for amounts
 * stored before that rounding.
 */
final class GatewayAmountUnits
{
    /**
     * Decimals of plugin amounts (hundredths).
     */
    public const PLUGIN_DECIMALS = CurrencyMinorUnits::PLUGIN_DECIMALS;
    /**
     * Plugin hundredths → gateway integer, rounded half up to the gateway's chargeable step.
     *
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @param int                 $hundredths Plugin amount.
     */
    public static function to_gateway(GatewayAmountPolicy $policy, int $hundredths): int
    {
        $units = self::rescale($hundredths, $policy->decimals - self::PLUGIN_DECIMALS);
        return self::round_to_multiple($units, $policy->multiple);
    }
    /**
     * Gateway integer → plugin hundredths (half up when the gateway has three decimals).
     *
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @param int                 $units    Gateway amount.
     */
    public static function from_gateway(GatewayAmountPolicy $policy, int $units): int
    {
        return self::rescale($units, self::PLUGIN_DECIMALS - $policy->decimals);
    }
    /**
     * Plugin hundredths → gateway decimal string, e.g. "150" for JPY 14974, "12.34" for USD 1234.
     *
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @param int                 $hundredths Plugin amount.
     */
    public static function to_decimal_string(GatewayAmountPolicy $policy, int $hundredths): string
    {
        $units = self::to_gateway($policy, $hundredths);
        $decimals = $policy->decimals;
        $sign = $units < 0 ? '-' : '';
        $units = \abs($units);
        if (0 === $decimals) {
            return $sign . $units;
        }
        $scale = 10 ** $decimals;
        return \sprintf('%s%d.%0' . $decimals . 'd', $sign, \intdiv($units, $scale), $units % $scale);
    }
    /**
     * Gateway decimal string → plugin hundredths; null when the value is not numeric.
     *
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @param string              $value    Decimal amount, e.g. "150" or "12.34".
     */
    public static function from_decimal_string(GatewayAmountPolicy $policy, string $value): ?int
    {
        $value = \trim($value);
        if ('' === $value || !\is_numeric($value)) {
            return null;
        }
        $units = (int) \round((float) $value * 10 ** $policy->decimals);
        return self::from_gateway($policy, $units);
    }
    /**
     * Whether two plugin amounts are the same charge at the gateway (same gateway integer).
     *
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @param int                 $first    Plugin amount.
     * @param int                 $second   Plugin amount.
     */
    public static function same_charge(GatewayAmountPolicy $policy, int $first, int $second): bool
    {
        return self::to_gateway($policy, $first) === self::to_gateway($policy, $second);
    }
    /**
     * Plugin amount of a gateway amount: the amount asked for when the gateway took exactly its
     * rounded value, otherwise the gateway amount converted back.
     *
     * @param GatewayAmountPolicy $policy Currency-specific gateway amount policy.
     * @param int                 $requested Plugin amount sent.
     * @param int                 $units     Gateway amount reported.
     */
    public static function reconcile(GatewayAmountPolicy $policy, int $requested, int $units): int
    {
        return self::to_gateway($policy, $requested) === $units ? $requested : self::from_gateway($policy, $units);
    }
    /**
     * Multiply by 10^shift, or divide by 10^-shift rounding half away from zero.
     *
     * @param int $amount Amount.
     * @param int $shift  Decimal shift.
     */
    private static function rescale(int $amount, int $shift): int
    {
        if ($shift >= 0) {
            return $amount * 10 ** $shift;
        }
        $divisor = 10 ** -$shift;
        return \intdiv(self::round_to_multiple($amount, $divisor), $divisor);
    }
    /**
     * Round half away from zero to a multiple.
     *
     * @param int $amount   Amount.
     * @param int $multiple Positive step.
     */
    private static function round_to_multiple(int $amount, int $multiple): int
    {
        return CurrencyMinorUnits::round_to_step($amount, $multiple);
    }
}
