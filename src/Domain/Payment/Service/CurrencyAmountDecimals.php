<?php

/**
 * ISO 4217 precision used by gateway amount policies.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/** ISO 4217 minor units for gateway amount policies; the table lives in {@see CurrencyMinorUnits}. */
final class CurrencyAmountDecimals
{
    /**
     * Currency precision, with two decimals for unlisted currencies.
     *
     * @param string $currency ISO 4217 code.
     */
    public static function for_currency(string $currency): int
    {
        return CurrencyMinorUnits::decimals($currency);
    }
}
