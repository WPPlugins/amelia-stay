<?php

/**
 * Major-unit float operations with half-up rounding (derived rate engine).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/**
 * Keeps {@see Money} small for PHPMD; used by derived-rate calculations only.
 */
final class MajorUnitMoneyMath
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Build money from a major-unit float rounded half up to the currency's decimals (at most 2:
     * whole units for JPY), then to cents.
     *
     * @param float        $major    Amount in major currency units.
     * @param CurrencyCode $currency Currency.
     *
     * @return Money
     *
     * @throws PricingException When invalid.
     */
    public static function from_major_float_rounded(float $major, \AmeliaStay\Domain\Shared\ValueObject\CurrencyCode $currency): \AmeliaStay\Domain\Shared\ValueObject\Money
    {
        if (!\is_finite($major)) {
            throw new PricingException('Amount must be finite.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        $rounded = \round($major, self::places($currency), \PHP_ROUND_HALF_UP);
        if ($rounded < 0.0) {
            $cents = (int) \round($rounded * 100);
            return \AmeliaStay\Domain\Shared\ValueObject\Money::from_minor_units_allow_negative($cents, $currency);
        }
        return new \AmeliaStay\Domain\Shared\ValueObject\Money(\number_format($rounded, 2, '.', ''), $currency);
    }
    /**
     * Add a delta in major units (rounded half up after add).
     *
     * @param Money $base         Base amount.
     * @param float $delta_major Delta in major units (e.g. -20.00).
     *
     * @return Money
     *
     * @throws PricingException When result invalid.
     */
    public static function add_major_units(\AmeliaStay\Domain\Shared\ValueObject\Money $base, float $delta_major): \AmeliaStay\Domain\Shared\ValueObject\Money
    {
        $sum = \round($base->amount_cents() / 100.0 + $delta_major, self::places($base->currency()), \PHP_ROUND_HALF_UP);
        return self::from_major_float_rounded($sum, $base->currency());
    }
    /**
     * Multiply major amount by a non-negative factor with 2-decimal rounding on the product.
     *
     * @param Money $base   Base amount.
     * @param float $factor Factor (e.g. 0.90).
     *
     * @return Money
     *
     * @throws PricingException When factor invalid.
     */
    public static function multiply_major_rounded(\AmeliaStay\Domain\Shared\ValueObject\Money $base, float $factor): \AmeliaStay\Domain\Shared\ValueObject\Money
    {
        if (!\is_finite($factor) || $factor < 0.0) {
            throw new PricingException('Factor must be a non-negative finite number.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        $product = \round($base->amount_cents() / 100.0 * $factor, self::places($base->currency()), \PHP_ROUND_HALF_UP);
        return self::from_major_float_rounded($product, $base->currency());
    }
    /**
     * Return the greater of two amounts (same currency).
     *
     * @param Money $a First.
     * @param Money $b Second.
     */
    public static function max_of(\AmeliaStay\Domain\Shared\ValueObject\Money $a, \AmeliaStay\Domain\Shared\ValueObject\Money $b): \AmeliaStay\Domain\Shared\ValueObject\Money
    {
        return $a->amount_cents() >= $b->amount_cents() ? $a : $b;
    }
    /**
     * Decimal places a derived amount keeps: the currency's ISO minor units, at most 2.
     *
     * @param CurrencyCode $currency Currency.
     */
    private static function places(\AmeliaStay\Domain\Shared\ValueObject\CurrencyCode $currency): int
    {
        return \min(CurrencyMinorUnits::PLUGIN_DECIMALS, CurrencyMinorUnits::decimals($currency->value()));
    }
}
