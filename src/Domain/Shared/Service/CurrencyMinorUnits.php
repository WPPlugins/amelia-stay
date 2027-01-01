<?php

/**
 * ISO 4217 minor units and rounding of plugin amounts to a currency's smallest unit.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin amounts are integers in hundredths of the major unit for every currency, so ¥150 is
 * 15000. A currency with no minor unit (JPY, KRW, …) cannot charge a fraction of a unit, so
 * pricing rounds each stored component (nightly price, discount, tax and fee line, deposit,
 * penalty) to a whole number of units here, and the folio, refunds and reports add up to what
 * the gateway charges. Three-decimal currencies (KWD, …) keep hundredths: plugin amounts cannot
 * hold a thousandth.
 *
 * A step that only one gateway has belongs to that gateway's amount policy, see
 * {@see \AmeliaStay\Domain\Payment\Service\GatewayAmountUnits}.
 *
 * ISO 4217 minor units: SIX list one (https://www.six-group.com/en/products-services/financial-information/data-standards.html).
 */
final class CurrencyMinorUnits
{
    /**
     * Decimals of plugin amounts (hundredths).
     */
    public const PLUGIN_DECIMALS = 2;
    /**
     * ISO 4217 currencies with no minor unit (SIX list one, CcyMnrUnts = 0).
     *
     * @var list<string>
     */
    private const ZERO_DECIMAL = array('BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF');
    /**
     * ISO 4217 currencies with three decimals (SIX list one, CcyMnrUnts = 3).
     *
     * @var list<string>
     */
    private const THREE_DECIMAL = array('BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND');
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * ISO 4217 minor units of a currency (0, 2 or 3).
     *
     * @param string $currency ISO 4217 code, any case.
     */
    public static function decimals(string $currency): int
    {
        $code = \strtoupper(\trim($currency));
        if (\in_array($code, self::ZERO_DECIMAL, \true)) {
            return 0;
        }
        return \in_array($code, self::THREE_DECIMAL, \true) ? 3 : 2;
    }
    /**
     * Smallest unit of the currency in plugin hundredths: 100 for JPY, 1 otherwise.
     *
     * @param string $currency ISO 4217 code, any case.
     */
    public static function step(string $currency): int
    {
        return 10 ** \max(0, self::PLUGIN_DECIMALS - self::decimals($currency));
    }
    /**
     * Round plugin hundredths half away from zero to the currency's smallest unit (JPY 14950 → 15000).
     *
     * @param int    $hundredths Plugin amount.
     * @param string $currency   ISO 4217 code, any case.
     */
    public static function round(int $hundredths, string $currency): int
    {
        return self::round_to_step($hundredths, self::step($currency));
    }
    /**
     * Round an unrounded amount in hundredths (a product or quotient) straight to the currency's
     * smallest unit, half away from zero, without rounding to hundredths first.
     *
     * @param float  $hundredths Amount in hundredths, possibly fractional.
     * @param string $currency   ISO 4217 code, any case.
     */
    public static function round_float(float $hundredths, string $currency): int
    {
        return self::round_float_to_step($hundredths, self::step($currency));
    }
    /**
     * Round an unrounded amount in hundredths straight to a multiple of a step, half away from
     * zero. A step of 1 is plain rounding to hundredths.
     *
     * @param float $hundredths Amount in hundredths, possibly fractional.
     * @param int   $step       Positive step in hundredths.
     */
    public static function round_float_to_step(float $hundredths, int $step): int
    {
        $step = \max(1, $step);
        return (int) \round($hundredths / $step, 0, \PHP_ROUND_HALF_UP) * $step;
    }
    /**
     * Round half away from zero to a multiple of a step.
     *
     * @param int $amount Amount.
     * @param int $step   Positive step.
     */
    public static function round_to_step(int $amount, int $step): int
    {
        if ($step <= 1) {
            return $amount;
        }
        $sign = $amount < 0 ? -1 : 1;
        return $sign * \intdiv(\abs($amount) + \intdiv($step, 2), $step) * $step;
    }
}
