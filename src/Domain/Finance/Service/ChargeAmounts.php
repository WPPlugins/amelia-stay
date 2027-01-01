<?php

/**
 * Charge arithmetic shared by the calculator and the replay of stored calculations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/**
 * One implementation of the per-person and exclusive-percentage amounts, so a stored calculation
 * recalculated for other guests rounds exactly as {@see DateScopedChargeCalculator} did.
 */
final class ChargeAmounts
{
    /** Utility class. */
    private function __construct()
    {
    }
    /**
     * Unrounded per-person amount: each guest group's unit (0 when the rule skips the group) times
     * its count times the charged nights.
     *
     * @param int $adult_unit  Charged adult unit in hundredths.
     * @param int $child_unit  Charged child unit in hundredths.
     * @param int $nights      Charged nights (1 for a once-per-stay charge).
     * @param int $adult_count Adults.
     * @param int $child_count Children.
     */
    public static function per_person(int $adult_unit, int $child_unit, int $nights, int $adult_count, int $child_count): int
    {
        return $adult_unit * $adult_count * $nights + $child_unit * $child_count * $nights;
    }
    /**
     * Exclusive percentage charge on a base, rounded once to the currency's smallest unit.
     *
     * @param int    $base_cents   Base in hundredths.
     * @param string $rate_percent Rate in percent, e.g. "10.00".
     * @param string $currency     ISO 4217 currency.
     */
    public static function exclusive_percentage(int $base_cents, string $rate_percent, string $currency): int
    {
        return CurrencyMinorUnits::round_float($base_cents * ((float) $rate_percent / 100.0), $currency);
    }
}
