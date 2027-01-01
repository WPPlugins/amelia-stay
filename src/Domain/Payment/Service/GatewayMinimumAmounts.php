<?php

/**
 * Minimum-charge arithmetic for a currency-specific gateway policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
/** Plugin amounts are always hundredths of the major currency unit. */
final class GatewayMinimumAmounts
{
    /** Smallest plugin amount. */
    public const SMALLEST_UNIT = 1;
    /**
     * Whether a positive charge is below the policy minimum after gateway rounding.
     *
     * @param GatewayAmountPolicy $policy Currency-specific gateway policy.
     * @param int                 $amount_cents Plugin hundredths.
     */
    public static function is_below_minimum(GatewayAmountPolicy $policy, int $amount_cents): bool
    {
        return null !== $policy->minimum && $amount_cents > 0 && $policy->to_gateway($amount_cents) < $policy->to_gateway($policy->minimum);
    }
    /**
     * One chargeable gateway step in plugin hundredths, at least one hundredth.
     *
     * @param int $decimals Gateway decimals.
     * @param int $multiple Gateway unit multiple.
     */
    public static function smallest_step(int $decimals, int $multiple): int
    {
        $shift = \AmeliaStay\Domain\Payment\Service\GatewayAmountUnits::PLUGIN_DECIMALS - $decimals;
        if ($shift >= 0) {
            return $multiple * 10 ** $shift;
        }
        return \max(self::SMALLEST_UNIT, \intdiv($multiple + 10 ** -$shift - 1, 10 ** -$shift));
    }
}
