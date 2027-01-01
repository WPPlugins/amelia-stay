<?php

/**
 * Monetary amount value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/**
 * Non-negative monetary amount paired with an ISO 4217 currency code.
 *
 * Internally stores the amount as an integer in the smallest currency unit
 * (cents) to avoid floating-point precision issues. Accepts a decimal string
 * on construction and provides typed accessors for both cents and formatted
 * decimal output.
 */
final class Money implements \AmeliaStay\Domain\Shared\ValueObject\ValueObject
{
    /**
     * Maximum supported amount in minor units (aligned with nightly rate validation).
     */
    public const MAX_CENTS = 9999999999;
    /**
     * Amount in smallest currency unit (e.g. cents).
     *
     * @var int
     */
    private int $amount_cents;
    /**
     * Currency code.
     *
     * @var CurrencyCode
     * @readonly
     */
    private \AmeliaStay\Domain\Shared\ValueObject\CurrencyCode $currency;
    /**
     * Constructor.
     *
     * @param string       $amount   Decimal amount string (e.g. "120.50").
     * @param CurrencyCode $currency ISO 4217 currency.
     *
     * @throws PricingException When amount is invalid.
     */
    public function __construct(string $amount, \AmeliaStay\Domain\Shared\ValueObject\CurrencyCode $currency)
    {
        $amount = \trim($amount);
        if (!\is_numeric($amount)) {
            throw new PricingException('Amount must be numeric.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        $cents = (int) \round((float) $amount * 100);
        self::assert_cents_range($cents);
        $this->amount_cents = $cents;
        $this->currency = $currency;
    }
    /**
     * Create money from smallest units.
     *
     * @param int          $amount_cents Amount in smallest units.
     * @param CurrencyCode $currency     ISO 4217 currency.
     *
     * @return self
     *
     * @throws PricingException When amount is invalid.
     */
    public static function from_minor_units(int $amount_cents, \AmeliaStay\Domain\Shared\ValueObject\CurrencyCode $currency): self
    {
        self::assert_cents_range($amount_cents);
        $self = new self('0', $currency);
        $self->amount_cents = $amount_cents;
        return $self;
    }
    /**
     * Like {@see from_minor_units()} but allows negative cents for derived-rate intermediates before floor clamp.
     *
     * @param int          $amount_cents Signed minor units.
     * @param CurrencyCode $currency     Currency.
     *
     * @return self
     *
     * @throws PricingException When out of supported range.
     */
    public static function from_minor_units_allow_negative(int $amount_cents, \AmeliaStay\Domain\Shared\ValueObject\CurrencyCode $currency): self
    {
        if ($amount_cents > self::MAX_CENTS || $amount_cents < -self::MAX_CENTS) {
            throw new PricingException('Amount exceeds maximum allowed value.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        $self = new self('0', $currency);
        $self->amount_cents = $amount_cents;
        return $self;
    }
    /**
     * Sum with another amount in the same currency.
     *
     * @param Money $other Other money.
     *
     * @return self
     *
     * @throws FinanceException When currencies differ.
     *
     * Delegates to {@see from_minor_units()}; that path throws {@see PricingException} when the
     * sum is negative or exceeds {@see self::MAX_CENTS}.
     */
    public function add(\AmeliaStay\Domain\Shared\ValueObject\Money $other): self
    {
        if (!$this->currency->equals($other->currency)) {
            throw new FinanceException('Cannot add money in different currencies.', 'ameliastay_finance_currency_mismatch', 422, array());
        }
        return self::from_minor_units($this->amount_cents + $other->amount_cents, $this->currency);
    }
    /**
     * Subtract another amount in the same currency.
     *
     * @param Money $other Other money.
     *
     * @return self
     *
     * @throws FinanceException When currencies differ.
     *
     * Delegates to {@see from_minor_units()}; that path throws {@see PricingException} when the
     * difference is negative or exceeds {@see self::MAX_CENTS}.
     */
    public function subtract(\AmeliaStay\Domain\Shared\ValueObject\Money $other): self
    {
        if (!$this->currency->equals($other->currency)) {
            throw new FinanceException('Cannot subtract money in different currencies.', 'ameliastay_finance_currency_mismatch', 422, array());
        }
        return self::from_minor_units($this->amount_cents - $other->amount_cents, $this->currency);
    }
    /**
     * Multiply the stored cents by a non-negative multiplier, rounding half up to the currency's
     * smallest unit (a cent for EUR, a whole yen for JPY).
     *
     * @param float $multiplier Non-negative multiplier.
     *
     * @return self
     *
     * @throws PricingException When multiplier is invalid.
     */
    public function multiply(float $multiplier): self
    {
        if (!\is_finite($multiplier) || $multiplier < 0.0) {
            throw new PricingException('Multiplier must be a non-negative finite number.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        $scaled_cents = CurrencyMinorUnits::round_float($this->amount_cents * $multiplier, $this->currency->value());
        if ($scaled_cents < 0) {
            return self::from_minor_units_allow_negative($scaled_cents, $this->currency);
        }
        return self::from_minor_units($scaled_cents, $this->currency);
    }
    /**
     * Amount in smallest currency unit (cents).
     */
    public function amount_cents(): int
    {
        return $this->amount_cents;
    }
    /**
     * Decimal string representation (e.g. "120.50").
     */
    public function to_decimal_string(): string
    {
        return \number_format($this->amount_cents / 100, 2, '.', '');
    }
    /**
     * Currency code.
     */
    public function currency(): \AmeliaStay\Domain\Shared\ValueObject\CurrencyCode
    {
        return $this->currency;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other object.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->amount_cents === $other->amount_cents && $this->currency->equals($other->currency);
    }
    /**
     * Validate cents range for this value object.
     *
     * @param int $cents Amount in smallest units.
     *
     * @return void
     *
     * @throws PricingException When value is out of range.
     */
    private static function assert_cents_range(int $cents): void
    {
        if ($cents < 0) {
            throw new PricingException('Amount must not be negative.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        if ($cents > self::MAX_CENTS) {
            throw new PricingException('Amount exceeds maximum allowed value.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
    }
}
