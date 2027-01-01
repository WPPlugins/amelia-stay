<?php

/**
 * The one price formatting rule (AMST-234).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
/**
 * Prints an amount in minor units the way Settings › General › Price format says.
 *
 * Emails and invoice PDFs call this class; the admin calls `formatPrice()` from
 * `packages/shared/src/price-format.ts`, which applies the same rule. Both run the
 * cases in `tests/Fixtures/price-format-cases.json`.
 *
 * Rule:
 * - integer arithmetic only; fewer than two decimal places round half away from zero;
 * - the minus sign comes first and is dropped when the printed amount is zero;
 * - the symbol comes from the currency of the amount, in the configured position;
 * - a currency without a symbol prints its ISO code, always separated by a space;
 * - an input that is not a three-letter code prints the bare number.
 */
final class PriceFormatter
{
    /**
     * Minor units per major unit; every supported currency is stored as cents.
     */
    private const MINOR_UNIT_DIGITS = 2;
    /**
     * Format an amount with its currency symbol.
     *
     * @param int         $cents    Signed amount in minor units.
     * @param string      $currency ISO 4217 code of the amount.
     * @param PriceFormat $format   Configured price format.
     */
    public static function format(int $cents, string $currency, PriceFormat $format): string
    {
        $scaled = self::scale(\abs($cents), $format->decimal_places);
        $sign = $cents < 0 && $scaled > 0 ? '-' : '';
        return $sign . self::with_symbol(self::number($scaled, $format), $currency, $format);
    }
    /**
     * Convert cents to an integer count of the smallest printed unit.
     *
     * @param int $cents  Absolute amount in minor units.
     * @param int $places Printed decimal places.
     */
    private static function scale(int $cents, int $places): int
    {
        if ($places >= self::MINOR_UNIT_DIGITS) {
            return $cents * 10 ** ($places - self::MINOR_UNIT_DIGITS);
        }
        $divisor = 10 ** (self::MINOR_UNIT_DIGITS - $places);
        return \intdiv($cents + \intdiv($divisor, 2), $divisor);
    }
    /**
     * Group the integer part and append the decimals.
     *
     * @param int         $scaled Amount in the smallest printed unit.
     * @param PriceFormat $format Configured price format.
     */
    private static function number(int $scaled, PriceFormat $format): string
    {
        $unit = 10 ** $format->decimal_places;
        $integer = \strrev(\implode($format->thousand_separator, \str_split(\strrev((string) \intdiv($scaled, $unit)), 3)));
        if (0 === $format->decimal_places) {
            return $integer;
        }
        return $integer . $format->decimal_separator . \str_pad((string) ($scaled % $unit), $format->decimal_places, '0', \STR_PAD_LEFT);
    }
    /**
     * Put the currency symbol or ISO code next to the number.
     *
     * @param string      $number   Formatted unsigned number.
     * @param string      $currency ISO 4217 code of the amount.
     * @param PriceFormat $format   Configured price format.
     */
    private static function with_symbol(string $number, string $currency, PriceFormat $format): string
    {
        $label = \AmeliaStay\Domain\Shared\Service\CurrencySymbols::label($currency);
        if ('' === $label) {
            return $number;
        }
        $space = $format->symbol_has_space() || !\AmeliaStay\Domain\Shared\Service\CurrencySymbols::has_symbol($currency) ? ' ' : '';
        return $format->symbol_is_before() ? $label . $space . $number : $number . $space . $label;
    }
}
