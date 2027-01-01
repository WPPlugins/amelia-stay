<?php

/**
 * Currency symbols for price display (AMST-234).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Service;

defined( 'ABSPATH' ) || exit;

/**
 * One symbol per currency, never shared between two currencies.
 *
 * The list is the disambiguated English set (`$` is only the US dollar, the Canadian
 * dollar is `CA$`), so a symbol always tells which currency the amount is in. A
 * currency that is not listed has no symbol and is printed with its ISO 4217 code.
 * `packages/shared/src/price-format.ts` holds the same list; the shared cases in
 * `tests/Fixtures/price-format-cases.json` keep both in step.
 */
final class CurrencySymbols
{
    /**
     * Symbol by ISO 4217 code.
     *
     * @var array<string, string>
     */
    private const SYMBOLS = array('AUD' => 'A$', 'BRL' => 'R$', 'CAD' => 'CA$', 'CNY' => 'CN¥', 'EUR' => '€', 'GBP' => '£', 'HKD' => 'HK$', 'ILS' => '₪', 'INR' => '₹', 'JPY' => '¥', 'KRW' => '₩', 'MXN' => 'MX$', 'NZD' => 'NZ$', 'PHP' => '₱', 'TWD' => 'NT$', 'USD' => '$', 'VND' => '₫', 'XAF' => 'FCFA', 'XCD' => 'EC$', 'XOF' => 'CFA', 'XPF' => 'CFPF');
    /**
     * Every currency that has a symbol.
     *
     * @return array<string, string> Symbol by ISO 4217 code.
     */
    public static function all(): array
    {
        return self::SYMBOLS;
    }
    /**
     * Uppercase three-letter code, or an empty string when the input is not one.
     *
     * @param string $currency Raw currency code.
     */
    public static function normalize_code(string $currency): string
    {
        $code = \strtoupper(\trim($currency));
        return 1 === \preg_match('/^[A-Z]{3}$/', $code) ? $code : '';
    }
    /**
     * Whether the currency has its own symbol.
     *
     * @param string $currency ISO 4217 code.
     */
    public static function has_symbol(string $currency): bool
    {
        return isset(self::SYMBOLS[self::normalize_code($currency)]);
    }
    /**
     * Text printed next to an amount in this currency.
     *
     * @param string $currency ISO 4217 code.
     * @return string The symbol, the ISO code when the currency has no symbol, or an empty
     *                string when the input is not a three-letter code.
     */
    public static function label(string $currency): string
    {
        $code = self::normalize_code($currency);
        return self::SYMBOLS[$code] ?? $code;
    }
}
